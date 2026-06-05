<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class EmpresasModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
    }

    public function test_admins_cannot_access_the_companies_module(): void
    {
        $admin = User::factory()->admin()->create(['company_id' => Company::factory()->create()->id]);

        $this->actingAs($admin)
            ->get(route('empresas.index'))
            ->assertForbidden();
    }

    public function test_super_can_access_the_companies_module(): void
    {
        $super = User::factory()->super()->create();

        $this->actingAs($super)
            ->get(route('empresas.index'))
            ->assertOk();
    }

    public function test_super_can_create_a_company(): void
    {
        $super = User::factory()->super()->create();

        Livewire::actingAs($super)
            ->test('pages::empresas.index')
            ->set('name', 'Nueva Empresa')
            ->set('email', 'hola@nueva.test')
            ->set('active', true)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('companies', ['name' => 'Nueva Empresa']);
    }

    public function test_super_can_logically_delete_a_company(): void
    {
        $super = User::factory()->super()->create();
        $company = Company::factory()->create();

        Livewire::actingAs($super)
            ->test('pages::empresas.index')
            ->call('confirmDelete', $company->id, 'soft')
            ->call('delete');

        $this->assertSoftDeleted('companies', ['id' => $company->id]);
    }

    public function test_super_can_physically_delete_a_company(): void
    {
        $super = User::factory()->super()->create();
        $company = Company::factory()->create();

        Livewire::actingAs($super)
            ->test('pages::empresas.index')
            ->call('confirmDelete', $company->id, 'force')
            ->call('delete');

        $this->assertDatabaseMissing('companies', ['id' => $company->id]);
    }

    public function test_physically_deleting_a_company_drags_its_users(): void
    {
        $super = User::factory()->super()->create();
        $company = Company::factory()->create();
        $active = User::factory()->create(['company_id' => $company->id]);
        $trashed = User::factory()->create(['company_id' => $company->id]);
        $trashed->delete(); // ya estaba borrado lógicamente
        $other = User::factory()->create(['company_id' => Company::factory()->create()->id]);

        Livewire::actingAs($super)
            ->test('pages::empresas.index')
            ->call('confirmDelete', $company->id, 'force')
            ->call('delete');

        // La empresa y TODOS sus usuarios (activos y borrados) desaparecen.
        $this->assertDatabaseMissing('companies', ['id' => $company->id]);
        $this->assertDatabaseMissing('users', ['id' => $active->id]);
        $this->assertDatabaseMissing('users', ['id' => $trashed->id]);
        // Usuarios de otras empresas no se ven afectados.
        $this->assertDatabaseHas('users', ['id' => $other->id]);
    }

    public function test_logically_deleting_a_company_keeps_its_users(): void
    {
        $super = User::factory()->super()->create();
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);

        Livewire::actingAs($super)
            ->test('pages::empresas.index')
            ->call('confirmDelete', $company->id, 'soft')
            ->call('delete');

        $this->assertSoftDeleted('companies', ['id' => $company->id]);
        // El borrado lógico de la empresa NO arrastra a sus usuarios.
        $this->assertDatabaseHas('users', ['id' => $user->id, 'deleted_at' => null]);
    }

    public function test_super_can_restore_a_company(): void
    {
        $super = User::factory()->super()->create();
        $company = Company::factory()->create();
        $company->delete();

        Livewire::actingAs($super)
            ->test('pages::empresas.index')
            ->call('restore', $company->id);

        $this->assertNotSoftDeleted('companies', ['id' => $company->id]);
    }

    public function test_super_can_open_a_company_detail_page(): void
    {
        $super = User::factory()->super()->create();
        $company = Company::factory()->create();

        $this->actingAs($super)
            ->get(route('empresas.show', $company))
            ->assertOk()
            ->assertSee($company->name);
    }

    public function test_admin_cannot_open_a_company_detail_page(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->admin()->create(['company_id' => $company->id]);

        $this->actingAs($admin)
            ->get(route('empresas.show', $company))
            ->assertForbidden();
    }

    public function test_super_can_create_a_user_from_the_company_detail(): void
    {
        $super = User::factory()->super()->create();
        $company = Company::factory()->create();

        Livewire::actingAs($super)
            ->test('pages::empresas.show', ['company' => $company])
            ->call('create')
            ->set('name', 'Empleado Uno')
            ->set('email', 'empleado1@detalle.test')
            ->set('role', 'client')
            ->set('password', 'password123')
            ->call('save')
            ->assertHasNoErrors();

        // El usuario se crea SIEMPRE dentro de esta empresa.
        $this->assertDatabaseHas('users', [
            'email' => 'empleado1@detalle.test',
            'company_id' => $company->id,
            'role' => 'client',
        ]);
    }

    public function test_company_detail_only_lists_users_of_that_company(): void
    {
        $super = User::factory()->super()->create();
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();
        $userA = User::factory()->create(['company_id' => $companyA->id, 'name' => 'Pertenece A']);
        $userB = User::factory()->create(['company_id' => $companyB->id, 'name' => 'Pertenece B']);

        Livewire::actingAs($super)
            ->test('pages::empresas.show', ['company' => $companyA])
            ->assertSee('Pertenece A')
            ->assertDontSee('Pertenece B');
    }

    public function test_super_can_physically_delete_a_user_from_the_company_detail(): void
    {
        $super = User::factory()->super()->create();
        $company = Company::factory()->create();
        $target = User::factory()->create(['company_id' => $company->id]);

        Livewire::actingAs($super)
            ->test('pages::empresas.show', ['company' => $company])
            ->call('confirmDelete', $target->id, 'force')
            ->call('delete');

        $this->assertDatabaseMissing('users', ['id' => $target->id]);
    }

    public function test_super_can_edit_the_company_from_the_detail_page(): void
    {
        $super = User::factory()->super()->create();
        $company = Company::factory()->create(['name' => 'Nombre Viejo', 'active' => true]);

        Livewire::actingAs($super)
            ->test('pages::empresas.show', ['company' => $company])
            ->call('editCompany')
            ->set('companyName', 'Nombre Nuevo')
            ->set('companyEmail', 'nuevo@empresa.test')
            ->set('companyActive', false)
            ->call('saveCompany')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
            'name' => 'Nombre Nuevo',
            'email' => 'nuevo@empresa.test',
            'active' => false,
        ]);
    }

    public function test_company_name_must_stay_unique_when_editing_from_detail(): void
    {
        $super = User::factory()->super()->create();
        Company::factory()->create(['name' => 'Empresa Ocupada']);
        $company = Company::factory()->create(['name' => 'Mi Empresa']);

        Livewire::actingAs($super)
            ->test('pages::empresas.show', ['company' => $company])
            ->call('editCompany')
            ->set('companyName', 'Empresa Ocupada')
            ->call('saveCompany')
            ->assertHasErrors('companyName');
    }
}
