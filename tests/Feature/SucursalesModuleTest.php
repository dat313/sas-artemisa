<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Sucursal;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SucursalesModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
    }

    public function test_clients_cannot_access_the_branches_module(): void
    {
        $client = User::factory()->create(['company_id' => Company::factory()->create()->id]);

        $this->actingAs($client)
            ->get(route('sucursales.index'))
            ->assertForbidden();
    }

    public function test_admin_can_access_the_branches_module(): void
    {
        $admin = User::factory()->admin()->create(['company_id' => Company::factory()->create()->id]);

        $this->actingAs($admin)
            ->get(route('sucursales.index'))
            ->assertOk();
    }

    public function test_admin_creates_branch_within_their_own_company(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->admin()->create(['company_id' => $company->id]);

        Livewire::actingAs($admin)
            ->test('pages::sucursales.index')
            ->call('create')
            ->set('name', 'Sucursal Admin')
            ->set('active', true)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('sucursales', [
            'name' => 'Sucursal Admin',
            'company_id' => $company->id,
        ]);
    }

    public function test_admin_only_sees_branches_of_their_company(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();
        $admin = User::factory()->admin()->create(['company_id' => $companyA->id]);
        Sucursal::factory()->create(['company_id' => $companyA->id, 'name' => 'Mia']);
        Sucursal::factory()->create(['company_id' => $companyB->id, 'name' => 'Ajena']);

        Livewire::actingAs($admin)
            ->test('pages::sucursales.index')
            ->assertSee('Mia')
            ->assertDontSee('Ajena');
    }

    public function test_admin_cannot_edit_a_branch_of_another_company(): void
    {
        $admin = User::factory()->admin()->create(['company_id' => Company::factory()->create()->id]);
        $foreign = Sucursal::factory()->create(['company_id' => Company::factory()->create()->id]);

        Livewire::actingAs($admin)
            ->test('pages::sucursales.index')
            ->call('edit', $foreign->id)
            ->assertStatus(403);
    }

    public function test_admin_cannot_physically_delete_a_branch(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->admin()->create(['company_id' => $company->id]);
        $branch = Sucursal::factory()->create(['company_id' => $company->id]);

        Livewire::actingAs($admin)
            ->test('pages::sucursales.index')
            ->call('confirmDelete', $branch->id, 'force')
            ->assertStatus(403);

        $this->assertDatabaseHas('sucursales', ['id' => $branch->id]);
    }

    public function test_super_can_physically_delete_a_branch(): void
    {
        $super = User::factory()->super()->create();
        $branch = Sucursal::factory()->create();

        Livewire::actingAs($super)
            ->test('pages::sucursales.index')
            ->call('confirmDelete', $branch->id, 'force')
            ->call('delete');

        $this->assertDatabaseMissing('sucursales', ['id' => $branch->id]);
    }

    public function test_admin_can_assign_staff_of_their_company_to_a_branch(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->admin()->create(['company_id' => $company->id]);
        $branch = Sucursal::factory()->create(['company_id' => $company->id]);
        $staffA = User::factory()->create(['company_id' => $company->id]);
        $staffB = User::factory()->create(['company_id' => $company->id]);

        Livewire::actingAs($admin)
            ->test('pages::sucursales.index')
            ->call('assign', $branch->id)
            ->set('selectedUserIds', [$staffA->id, $staffB->id])
            ->call('saveAssignment');

        $this->assertDatabaseHas('sucursal_user', ['sucursal_id' => $branch->id, 'user_id' => $staffA->id]);
        $this->assertDatabaseHas('sucursal_user', ['sucursal_id' => $branch->id, 'user_id' => $staffB->id]);
        $this->assertEqualsCanonicalizing([$staffA->id, $staffB->id], $branch->users()->pluck('users.id')->all());
    }

    public function test_assignment_ignores_users_from_other_companies(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->admin()->create(['company_id' => $company->id]);
        $branch = Sucursal::factory()->create(['company_id' => $company->id]);
        $foreigner = User::factory()->create(['company_id' => Company::factory()->create()->id]);

        Livewire::actingAs($admin)
            ->test('pages::sucursales.index')
            ->call('assign', $branch->id)
            ->set('selectedUserIds', [$foreigner->id])
            ->call('saveAssignment');

        $this->assertDatabaseMissing('sucursal_user', ['user_id' => $foreigner->id]);
    }

    public function test_a_user_can_belong_to_many_branches(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $b1 = Sucursal::factory()->create(['company_id' => $company->id]);
        $b2 = Sucursal::factory()->create(['company_id' => $company->id]);

        $user->sucursales()->sync([$b1->id, $b2->id]);

        $this->assertCount(2, $user->fresh()->sucursales);
    }
}
