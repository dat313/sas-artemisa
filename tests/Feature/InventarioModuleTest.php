<?php

namespace Tests\Feature;

use App\Enums\MovementStatus;
use App\Enums\MovementType;
use App\Exceptions\InsufficientStockException;
use App\Models\Company;
use App\Models\InventoryMovement;
use App\Models\InventoryProduct;
use App\Models\Sucursal;
use App\Models\User;
use App\Services\Inventory\StockService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class InventarioModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
    }

    protected function context(string $role = 'inventario'): array
    {
        $company = Company::factory()->create();
        $branch = Sucursal::factory()->create(['company_id' => $company->id]);
        $user = User::factory()->create(['company_id' => $company->id, 'role' => $role]);
        $product = InventoryProduct::factory()->create(['company_id' => $company->id, 'min_stock' => 10]);

        return compact('company', 'branch', 'user', 'product');
    }

    protected function movementData(array $c, MovementType $type, float $qty): array
    {
        return [
            'company_id' => $c['company']->id,
            'branch_id' => $c['branch']->id,
            'product_id' => $c['product']->id,
            'movement_type' => $type,
            'quantity' => $qty,
            'user_id' => $c['user']->id,
        ];
    }

    public function test_entrada_increases_stock(): void
    {
        $c = $this->context();
        $service = app(StockService::class);

        $service->applyMovement($this->movementData($c, MovementType::Entrada, 25));

        $this->assertEquals(25.0, $c['product']->fresh()->totalStock());
    }

    public function test_salida_decreases_stock(): void
    {
        $c = $this->context();
        $service = app(StockService::class);

        $service->applyMovement($this->movementData($c, MovementType::Entrada, 25));
        $service->applyMovement($this->movementData($c, MovementType::Salida, 10));

        $this->assertEquals(15.0, $c['product']->fresh()->totalStock());
    }

    public function test_salida_without_enough_stock_is_rejected(): void
    {
        $c = $this->context();
        $service = app(StockService::class);
        $service->applyMovement($this->movementData($c, MovementType::Entrada, 5));

        $this->expectException(InsufficientStockException::class);
        $service->applyMovement($this->movementData($c, MovementType::Salida, 10));
    }

    public function test_negative_adjustment_reduces_stock(): void
    {
        $c = $this->context();
        $service = app(StockService::class);
        $service->applyMovement($this->movementData($c, MovementType::Entrada, 20));

        $service->applyMovement($this->movementData($c, MovementType::Ajuste, -8));

        $this->assertEquals(12.0, $c['product']->fresh()->totalStock());
    }

    public function test_reverting_a_movement_creates_inverse_and_marks_original(): void
    {
        $c = $this->context();
        $service = app(StockService::class);
        $entrada = $service->applyMovement($this->movementData($c, MovementType::Entrada, 30));

        $service->revertMovement($entrada, $c['user']->id);

        $this->assertEquals(0.0, $c['product']->fresh()->totalStock());
        $this->assertEquals(MovementStatus::Revertido, $entrada->fresh()->status);
        $this->assertDatabaseHas('inventory_movements', ['reversal_of_id' => $entrada->id]);
    }

    public function test_transfer_moves_stock_between_branches(): void
    {
        $c = $this->context();
        $other = Sucursal::factory()->create(['company_id' => $c['company']->id]);
        $service = app(StockService::class);
        $service->applyMovement($this->movementData($c, MovementType::Entrada, 40));

        $service->transfer([
            'company_id' => $c['company']->id,
            'product_id' => $c['product']->id,
            'from_branch_id' => $c['branch']->id,
            'to_branch_id' => $other->id,
            'quantity' => 15,
            'user_id' => $c['user']->id,
        ]);

        $this->assertEquals(25.0, $c['product']->fresh()->totalStock($c['branch']->id));
        $this->assertEquals(15.0, $c['product']->fresh()->totalStock($other->id));
    }

    public function test_low_stock_alert_is_generated(): void
    {
        $c = $this->context(); // min_stock 10
        $service = app(StockService::class);
        $service->applyMovement($this->movementData($c, MovementType::Entrada, 5));

        $this->assertDatabaseHas('inventory_alerts', [
            'product_id' => $c['product']->id,
            'type' => 'low_stock',
            'resolved_at' => null,
        ]);
    }

    public function test_low_stock_alert_resolves_when_restocked(): void
    {
        $c = $this->context();
        $service = app(StockService::class);
        $service->applyMovement($this->movementData($c, MovementType::Entrada, 5));
        $service->applyMovement($this->movementData($c, MovementType::Entrada, 50));

        $this->assertDatabaseMissing('inventory_alerts', [
            'product_id' => $c['product']->id,
            'type' => 'low_stock',
            'resolved_at' => null,
        ]);
    }

    public function test_client_cannot_access_inventory(): void
    {
        $client = User::factory()->create(['company_id' => Company::factory()->create()->id, 'role' => 'client']);

        $this->actingAs($client)->get(route('inventario.index'))->assertForbidden();
    }

    public function test_inventory_manager_can_access_inventory(): void
    {
        $c = $this->context('inventario');

        $this->actingAs($c['user'])->get(route('inventario.index'))->assertOk();
    }

    public function test_reception_cannot_see_costs(): void
    {
        $company = Company::factory()->create();
        $reception = User::factory()->create(['company_id' => $company->id, 'role' => 'recepcion']);

        Livewire::actingAs($reception)
            ->test('pages::inventario.index')
            ->assertSet('canSeeCosts', false);
    }

    public function test_inventory_manager_can_see_costs(): void
    {
        $c = $this->context('inventario');

        Livewire::actingAs($c['user'])
            ->test('pages::inventario.index')
            ->assertSet('canSeeCosts', true);
    }

    public function test_inventory_manager_can_create_a_product(): void
    {
        $c = $this->context('inventario');

        Livewire::actingAs($c['user'])
            ->test('pages::inventario.index')
            ->call('create')
            ->set('name', 'Gasas estériles')
            ->set('sku', 'GASA-01')
            ->set('type', 'insumo')
            ->set('unit', 'paquete')
            ->set('min_stock', 5)
            ->set('unit_cost', 12.5)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('inventory_products', [
            'sku' => 'GASA-01',
            'company_id' => $c['company']->id,
        ]);
    }

    public function test_registering_an_outbound_movement_beyond_stock_shows_error(): void
    {
        $c = $this->context('inventario');
        app(StockService::class)->applyMovement($this->movementData($c, MovementType::Entrada, 3));

        Livewire::actingAs($c['user'])
            ->test('pages::inventario.index')
            ->call('movement', $c['product']->id)
            ->set('movType', 'salida')
            ->set('movBranchId', $c['branch']->id)
            ->set('movQuantity', 10)
            ->call('registerMovement')
            ->assertHasErrors('movQuantity');

        $this->assertEquals(3.0, $c['product']->fresh()->totalStock());
    }

    public function test_admin_cannot_edit_product_of_another_company(): void
    {
        $admin = User::factory()->admin()->create(['company_id' => Company::factory()->create()->id]);
        $foreign = InventoryProduct::factory()->create(['company_id' => Company::factory()->create()->id]);

        $this->assertFalse($admin->can('update', $foreign));
    }

    public function test_inventory_sub_pages_render(): void
    {
        $super = User::factory()->super()->create();

        foreach (['inventario.index', 'inventario.movimientos', 'inventario.alertas', 'inventario.categorias', 'inventario.proveedores'] as $route) {
            $this->actingAs($super)->get(route($route))->assertOk();
        }
    }

    public function test_movements_are_never_deleted_only_reverted(): void
    {
        $c = $this->context();
        $service = app(StockService::class);
        $entrada = $service->applyMovement($this->movementData($c, MovementType::Entrada, 10));

        $service->revertMovement($entrada, $c['user']->id);

        // El movimiento original sigue existiendo (no se borra), solo cambia de estatus.
        $this->assertDatabaseHas('inventory_movements', ['id' => $entrada->id, 'status' => 'revertido']);
        $this->assertEquals(2, InventoryMovement::count());
    }
}
