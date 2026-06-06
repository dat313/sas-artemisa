<?php

namespace Tests\Feature;

use App\Enums\CleaningCardStatus;
use App\Enums\InstrumentStatus;
use App\Enums\MovementType;
use App\Enums\ReservationStatus;
use App\Exceptions\InsufficientStockException;
use App\Models\CleaningCard;
use App\Models\Company;
use App\Models\Espacio;
use App\Models\Instrument;
use App\Models\InventoryProduct;
use App\Models\Reservation;
use App\Models\Sucursal;
use App\Models\User;
use App\Services\Clinical\CleaningService;
use App\Services\Clinical\ProcedureService;
use App\Services\Inventory\StockService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class LimpiezaModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
    }

    protected function context(): array
    {
        $company = Company::factory()->create();
        $branch = Sucursal::factory()->create(['company_id' => $company->id]);
        $space = Espacio::factory()->create(['sucursal_id' => $branch->id]);
        $doctor = User::factory()->create(['company_id' => $company->id, 'role' => 'doctor']);
        $reservation = Reservation::create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'space_id' => $space->id,
            'reserved_by_user_id' => $doctor->id,
            'responsible_user_id' => $doctor->id,
            'start_at' => '2026-07-06 10:00',
            'end_at' => '2026-07-06 11:00',
            'status' => ReservationStatus::Pendiente->value,
        ]);

        return compact('company', 'branch', 'space', 'doctor', 'reservation');
    }

    protected function stockedProduct(array $c, float $qty = 100): InventoryProduct
    {
        $p = InventoryProduct::factory()->create(['company_id' => $c['company']->id]);
        app(StockService::class)->applyMovement([
            'company_id' => $c['company']->id,
            'branch_id' => $c['branch']->id,
            'product_id' => $p->id,
            'movement_type' => MovementType::Entrada,
            'quantity' => $qty,
            'user_id' => $c['doctor']->id,
        ]);

        return $p;
    }

    protected function instrument(array $c, array $extra = []): Instrument
    {
        return Instrument::factory()->create(array_merge([
            'company_id' => $c['company']->id,
            'branch_id' => $c['branch']->id,
        ], $extra));
    }

    public function test_completing_with_instruments_generates_card_and_discounts_supplies(): void
    {
        $c = $this->context();
        $product = $this->stockedProduct($c, 100);
        $instrument = $this->instrument($c);

        $result = app(ProcedureService::class)->complete(
            $c['reservation'],
            [['instrument_id' => $instrument->id, 'quantity' => 1]],
            [['product_id' => $product->id, 'quantity' => 3]],
            $c['doctor']->id,
        );

        $this->assertEquals(ReservationStatus::Completada, $c['reservation']->fresh()->status);
        $this->assertEquals(97.0, $product->fresh()->totalStock());
        $this->assertNotNull($result['card']);
        $this->assertEquals(1, $result['card']->items()->count());
        $this->assertEquals(InstrumentStatus::PendienteLimpieza, $instrument->fresh()->status);
        $this->assertDatabaseHas('inventory_movements', [
            'reservation_id' => $c['reservation']->id,
            'movement_type' => 'uso_reserva',
        ]);
    }

    public function test_completing_without_instruments_does_not_create_card(): void
    {
        $c = $this->context();
        $product = $this->stockedProduct($c, 50);

        $result = app(ProcedureService::class)->complete(
            $c['reservation'], [], [['product_id' => $product->id, 'quantity' => 2]], $c['doctor']->id,
        );

        $this->assertNull($result['card']);
        $this->assertEquals(0, CleaningCard::count());
        $this->assertEquals(48.0, $product->fresh()->totalStock());
        $this->assertEquals(ReservationStatus::Completada, $c['reservation']->fresh()->status);
    }

    public function test_insufficient_stock_rolls_back_everything(): void
    {
        $c = $this->context();
        $product = InventoryProduct::factory()->create(['company_id' => $c['company']->id]); // no stock
        $instrument = $this->instrument($c);

        try {
            app(ProcedureService::class)->complete(
                $c['reservation'],
                [['instrument_id' => $instrument->id, 'quantity' => 1]],
                [['product_id' => $product->id, 'quantity' => 1]],
                $c['doctor']->id,
            );
            $this->fail('Expected InsufficientStockException');
        } catch (InsufficientStockException) {
            // expected
        }

        $this->assertEquals(ReservationStatus::Pendiente, $c['reservation']->fresh()->status);
        $this->assertEquals(0, CleaningCard::count());
        $this->assertEquals(InstrumentStatus::Disponible, $instrument->fresh()->status);
        $this->assertDatabaseMissing('reservation_instruments', ['reservation_id' => $c['reservation']->id]);
    }

    public function test_cannot_use_damaged_instrument(): void
    {
        $c = $this->context();
        $instrument = $this->instrument($c, ['status' => InstrumentStatus::Danado->value]);

        $this->expectException(RuntimeException::class);
        app(ProcedureService::class)->complete(
            $c['reservation'], [['instrument_id' => $instrument->id, 'quantity' => 1]], [], $c['doctor']->id,
        );
    }

    public function test_cleaning_lifecycle_returns_instrument_to_sterilized(): void
    {
        $c = $this->context();
        $instrument = $this->instrument($c, ['requires_sterilization' => true]);
        $card = app(ProcedureService::class)->complete(
            $c['reservation'], [['instrument_id' => $instrument->id, 'quantity' => 1]], [], $c['doctor']->id,
        )['card'];

        $cleaning = app(CleaningService::class);
        $cleaning->startCleaning($card, $c['doctor']->id);
        $this->assertEquals(InstrumentStatus::EnLimpieza, $instrument->fresh()->status);

        $cleaning->completeCleaning($card->fresh(), $c['doctor']->id, 'limpio');
        $cleaning->completeSterilization($card->fresh(), $c['doctor']->id);

        $this->assertEquals(CleaningCardStatus::EsterilizacionCompletada, $card->fresh()->status);
        $this->assertEquals(InstrumentStatus::Esterilizado, $instrument->fresh()->status);
        $this->assertGreaterThanOrEqual(3, $card->statusHistory()->count());
    }

    public function test_non_sterilizable_instrument_returns_to_available_after_cleaning(): void
    {
        $c = $this->context();
        $instrument = $this->instrument($c, ['requires_sterilization' => false]);
        $card = app(ProcedureService::class)->complete(
            $c['reservation'], [['instrument_id' => $instrument->id, 'quantity' => 1]], [], $c['doctor']->id,
        )['card'];

        $cleaning = app(CleaningService::class);
        $cleaning->startCleaning($card, $c['doctor']->id);
        $cleaning->completeCleaning($card->fresh(), $c['doctor']->id);

        $this->assertEquals(InstrumentStatus::Disponible, $instrument->fresh()->status);
    }

    public function test_cannot_complete_cleaning_without_responsible(): void
    {
        $c = $this->context();
        $card = CleaningCard::create([
            'company_id' => $c['company']->id,
            'branch_id' => $c['branch']->id,
            'card_number' => 'TL-X1',
            'status' => CleaningCardStatus::EnLimpieza->value,
        ]);
        $instrument = $this->instrument($c);
        $card->items()->create(['company_id' => $c['company']->id, 'instrument_id' => $instrument->id, 'quantity' => 1, 'status' => 'en_limpieza']);

        $this->expectException(RuntimeException::class);
        app(CleaningService::class)->completeCleaning($card, $c['doctor']->id);
    }

    public function test_rejecting_card_returns_instruments_to_available(): void
    {
        $c = $this->context();
        $instrument = $this->instrument($c);
        $card = app(ProcedureService::class)->complete(
            $c['reservation'], [['instrument_id' => $instrument->id, 'quantity' => 1]], [], $c['doctor']->id,
        )['card'];

        app(CleaningService::class)->reject($card, $c['doctor']->id, 'No corresponde');

        $this->assertEquals(CleaningCardStatus::Rechazada, $card->fresh()->status);
        $this->assertEquals(InstrumentStatus::Disponible, $instrument->fresh()->status);
    }

    public function test_report_damaged_marks_instrument(): void
    {
        $c = $this->context();
        $instrument = $this->instrument($c);
        $card = app(ProcedureService::class)->complete(
            $c['reservation'], [['instrument_id' => $instrument->id, 'quantity' => 1]], [], $c['doctor']->id,
        )['card'];

        app(CleaningService::class)->reportDamaged($card, $instrument->id, $c['doctor']->id, 'Punta rota');

        $this->assertEquals(InstrumentStatus::Danado, $instrument->fresh()->status);
    }

    public function test_recepcion_can_process_cleaning_but_auditor_cannot(): void
    {
        $company = Company::factory()->create();
        $card = CleaningCard::create([
            'company_id' => $company->id,
            'branch_id' => Sucursal::factory()->create(['company_id' => $company->id])->id,
            'card_number' => 'TL-Z1',
            'status' => CleaningCardStatus::PendienteLimpieza->value,
        ]);
        $recepcion = User::factory()->create(['company_id' => $company->id, 'role' => 'recepcion']);
        $auditor = User::factory()->create(['company_id' => $company->id, 'role' => 'auditor']);

        $this->assertTrue($recepcion->can('process', $card));
        $this->assertFalse($auditor->can('process', $card));
    }

    public function test_module_pages_render(): void
    {
        $super = User::factory()->super()->create();

        foreach (['servicios.index', 'instrumental.index', 'instrumental.categorias', 'limpieza.index'] as $route) {
            $this->actingAs($super)->get(route($route))->assertOk();
        }
    }

    public function test_close_procedure_through_ui_completes_and_generates_card(): void
    {
        $c = $this->context();
        $product = $this->stockedProduct($c, 100);
        $instrument = $this->instrument($c);

        Livewire::actingAs($c['doctor'])
            ->test('pages::reservas.index')
            ->call('openClose', $c['reservation']->id)
            ->set('closeInstrumentRows', [['instrument_id' => $instrument->id, 'qty' => 1]])
            ->set('closeSupplyRows', [['product_id' => $product->id, 'qty' => 2]])
            ->call('confirmComplete');

        $this->assertEquals(ReservationStatus::Completada, $c['reservation']->fresh()->status);
        $this->assertEquals(1, CleaningCard::where('reservation_id', $c['reservation']->id)->count());
        $this->assertEquals(98.0, $product->fresh()->totalStock());
    }
}
