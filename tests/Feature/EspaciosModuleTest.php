<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Espacio;
use App\Models\Sucursal;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class EspaciosModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
    }

    public function test_admin_can_open_branch_detail_of_their_company(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->admin()->create(['company_id' => $company->id]);
        $branch = Sucursal::factory()->create(['company_id' => $company->id]);

        $this->actingAs($admin)
            ->get(route('sucursales.show', $branch))
            ->assertOk();
    }

    public function test_admin_cannot_open_branch_detail_of_another_company(): void
    {
        $admin = User::factory()->admin()->create(['company_id' => Company::factory()->create()->id]);
        $foreign = Sucursal::factory()->create(['company_id' => Company::factory()->create()->id]);

        $this->actingAs($admin)
            ->get(route('sucursales.show', $foreign))
            ->assertForbidden();
    }

    public function test_admin_can_create_a_space_in_their_branch(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->admin()->create(['company_id' => $company->id]);
        $branch = Sucursal::factory()->create(['company_id' => $company->id]);

        Livewire::actingAs($admin)
            ->test('pages::sucursales.show', ['sucursal' => $branch])
            ->call('create')
            ->set('name', 'Sala Demo')
            ->set('rental_type', 'hora')
            ->set('price_hour', 120)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('espacios', [
            'name' => 'Sala Demo',
            'sucursal_id' => $branch->id,
            'rental_type' => 'hora',
        ]);
    }

    public function test_daily_only_space_does_not_persist_an_hourly_price(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->admin()->create(['company_id' => $company->id]);
        $branch = Sucursal::factory()->create(['company_id' => $company->id]);

        Livewire::actingAs($admin)
            ->test('pages::sucursales.show', ['sucursal' => $branch])
            ->call('create')
            ->set('name', 'Oficina Dia')
            ->set('rental_type', 'dia')
            ->set('price_hour', 99)
            ->set('price_day', 700)
            ->call('save')
            ->assertHasNoErrors();

        $espacio = Espacio::where('name', 'Oficina Dia')->first();
        $this->assertNull($espacio->price_hour);
        $this->assertEquals('700.00', $espacio->price_day);
    }

    public function test_admin_cannot_manage_spaces_of_another_companys_branch(): void
    {
        $admin = User::factory()->admin()->create(['company_id' => Company::factory()->create()->id]);
        $foreignBranch = Sucursal::factory()->create(['company_id' => Company::factory()->create()->id]);
        $foreignSpace = Espacio::factory()->create(['sucursal_id' => $foreignBranch->id]);

        // No puede abrir la sucursal ajena (403 en la ruta).
        $this->actingAs($admin)
            ->get(route('sucursales.show', $foreignBranch))
            ->assertForbidden();

        $this->assertFalse($admin->can('update', $foreignSpace));
    }

    public function test_admin_cannot_physically_delete_a_space(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->admin()->create(['company_id' => $company->id]);
        $branch = Sucursal::factory()->create(['company_id' => $company->id]);
        $space = Espacio::factory()->create(['sucursal_id' => $branch->id]);

        Livewire::actingAs($admin)
            ->test('pages::sucursales.show', ['sucursal' => $branch])
            ->call('confirmDelete', $space->id, 'force')
            ->assertStatus(403);

        $this->assertDatabaseHas('espacios', ['id' => $space->id]);
    }

    public function test_super_can_physically_delete_a_space(): void
    {
        $super = User::factory()->super()->create();
        $branch = Sucursal::factory()->create();
        $space = Espacio::factory()->create(['sucursal_id' => $branch->id]);

        Livewire::actingAs($super)
            ->test('pages::sucursales.show', ['sucursal' => $branch])
            ->call('confirmDelete', $space->id, 'force')
            ->call('delete');

        $this->assertDatabaseMissing('espacios', ['id' => $space->id]);
    }

    public function test_staff_can_be_assigned_to_a_space_with_dedication(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->admin()->create(['company_id' => $company->id]);
        $branch = Sucursal::factory()->create(['company_id' => $company->id]);
        $space = Espacio::factory()->create(['sucursal_id' => $branch->id]);
        $full = User::factory()->create(['company_id' => $company->id]);
        $part = User::factory()->create(['company_id' => $company->id]);

        Livewire::actingAs($admin)
            ->test('pages::sucursales.show', ['sucursal' => $branch])
            ->call('assign', $space->id)
            ->set("assignments.{$full->id}", 'total')
            ->set("assignments.{$part->id}", 'parcial')
            ->call('saveAssignment');

        $this->assertDatabaseHas('espacio_user', [
            'espacio_id' => $space->id, 'user_id' => $full->id, 'dedication' => 'total',
        ]);
        $this->assertDatabaseHas('espacio_user', [
            'espacio_id' => $space->id, 'user_id' => $part->id, 'dedication' => 'parcial',
        ]);
    }

    public function test_assignment_ignores_users_from_other_companies(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->admin()->create(['company_id' => $company->id]);
        $branch = Sucursal::factory()->create(['company_id' => $company->id]);
        $space = Espacio::factory()->create(['sucursal_id' => $branch->id]);
        $foreigner = User::factory()->create(['company_id' => Company::factory()->create()->id]);

        Livewire::actingAs($admin)
            ->test('pages::sucursales.show', ['sucursal' => $branch])
            ->call('assign', $space->id)
            ->set("assignments.{$foreigner->id}", 'total')
            ->call('saveAssignment');

        $this->assertDatabaseMissing('espacio_user', ['user_id' => $foreigner->id]);
    }

    public function test_a_user_can_be_assigned_to_many_spaces(): void
    {
        $company = Company::factory()->create();
        $branch = Sucursal::factory()->create(['company_id' => $company->id]);
        $user = User::factory()->create(['company_id' => $company->id]);
        $s1 = Espacio::factory()->create(['sucursal_id' => $branch->id]);
        $s2 = Espacio::factory()->create(['sucursal_id' => $branch->id]);

        $user->espacios()->attach([
            $s1->id => ['dedication' => 'total'],
            $s2->id => ['dedication' => 'parcial'],
        ]);

        $this->assertCount(2, $user->fresh()->espacios);
    }

    public function test_deleting_a_branch_cascades_its_spaces_on_force_delete(): void
    {
        $super = User::factory()->super()->create();
        $branch = Sucursal::factory()->create();
        $space = Espacio::factory()->create(['sucursal_id' => $branch->id]);

        $branch->forceDelete();

        $this->assertDatabaseMissing('espacios', ['id' => $space->id]);
    }
}
