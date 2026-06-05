<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class UsuariosModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
    }

    public function test_clients_cannot_access_the_users_module(): void
    {
        $client = User::factory()->create(); // rol client por defecto

        $this->actingAs($client)
            ->get(route('usuarios.index'))
            ->assertForbidden();
    }

    public function test_super_user_can_access_the_users_module(): void
    {
        $super = User::factory()->super()->create();

        $this->actingAs($super)
            ->get(route('usuarios.index'))
            ->assertOk();
    }

    public function test_super_sees_users_from_all_companies(): void
    {
        $a = Company::factory()->create();
        $b = Company::factory()->create();
        User::factory()->create(['company_id' => $a->id]);
        User::factory()->create(['company_id' => $b->id]);
        $super = User::factory()->super()->create();

        Livewire::actingAs($super)
            ->test('pages::usuarios.index')
            ->assertSee($a->users->first()->email)
            ->assertSee($b->users->first()->email);
    }

    public function test_admin_only_sees_users_from_their_company(): void
    {
        $own = Company::factory()->create();
        $other = Company::factory()->create();
        $mine = User::factory()->create(['company_id' => $own->id, 'email' => 'mine@demo.test']);
        $theirs = User::factory()->create(['company_id' => $other->id, 'email' => 'theirs@other.test']);
        $admin = User::factory()->admin()->create(['company_id' => $own->id]);

        Livewire::actingAs($admin)
            ->test('pages::usuarios.index')
            ->assertSee('mine@demo.test')
            ->assertDontSee('theirs@other.test');
    }

    public function test_admin_creates_users_inside_their_own_company(): void
    {
        $own = Company::factory()->create();
        $admin = User::factory()->admin()->create(['company_id' => $own->id]);

        Livewire::actingAs($admin)
            ->test('pages::usuarios.index')
            ->set('name', 'Nuevo Cliente')
            ->set('email', 'nuevo@demo.test')
            ->set('password', 'password1234')
            ->set('role', 'client')
            ->set('company_id', null) // intenta sin empresa...
            ->call('save')
            ->assertHasNoErrors();

        $created = User::where('email', 'nuevo@demo.test')->first();
        $this->assertNotNull($created);
        // ...pero el servidor lo fuerza a la empresa del admin.
        $this->assertSame($own->id, $created->company_id);
    }

    public function test_admin_cannot_create_a_super_user(): void
    {
        $own = Company::factory()->create();
        $admin = User::factory()->admin()->create(['company_id' => $own->id]);

        Livewire::actingAs($admin)
            ->test('pages::usuarios.index')
            ->set('name', 'Intruso')
            ->set('email', 'intruso@demo.test')
            ->set('password', 'password1234')
            ->set('role', 'super')
            ->call('save')
            ->assertHasNoErrors();

        $created = User::where('email', 'intruso@demo.test')->first();
        $this->assertSame('admin', $created->role->value); // degradado a admin
    }

    public function test_admin_can_soft_delete_a_user_of_their_company(): void
    {
        $own = Company::factory()->create();
        $admin = User::factory()->admin()->create(['company_id' => $own->id]);
        $target = User::factory()->create(['company_id' => $own->id]);

        Livewire::actingAs($admin)
            ->test('pages::usuarios.index')
            ->call('confirmDelete', $target->id)
            ->call('delete');

        $this->assertSoftDeleted('users', ['id' => $target->id]);
    }

    public function test_admin_cannot_delete_a_user_from_another_company(): void
    {
        $own = Company::factory()->create();
        $other = Company::factory()->create();
        $admin = User::factory()->admin()->create(['company_id' => $own->id]);
        $target = User::factory()->create(['company_id' => $other->id]);

        Livewire::actingAs($admin)
            ->test('pages::usuarios.index')
            ->call('confirmDelete', $target->id)
            ->assertStatus(403);

        $this->assertNotSoftDeleted('users', ['id' => $target->id]);
    }

    public function test_super_can_logically_delete_an_admin(): void
    {
        $super = User::factory()->super()->create();
        $admin = User::factory()->admin()->create(['company_id' => Company::factory()->create()->id]);

        Livewire::actingAs($super)
            ->test('pages::usuarios.index')
            ->call('confirmDelete', $admin->id, 'soft')
            ->call('delete');

        $this->assertSoftDeleted('users', ['id' => $admin->id]);
    }

    public function test_super_can_physically_delete_a_user(): void
    {
        $super = User::factory()->super()->create();
        $target = User::factory()->create(['company_id' => Company::factory()->create()->id]);

        Livewire::actingAs($super)
            ->test('pages::usuarios.index')
            ->call('confirmDelete', $target->id, 'force')
            ->call('delete');

        // Borrado físico: el registro ya no existe ni siquiera con withTrashed.
        $this->assertDatabaseMissing('users', ['id' => $target->id]);
    }

    public function test_admin_cannot_physically_delete_a_user(): void
    {
        $own = Company::factory()->create();
        $admin = User::factory()->admin()->create(['company_id' => $own->id]);
        $target = User::factory()->create(['company_id' => $own->id]);

        Livewire::actingAs($admin)
            ->test('pages::usuarios.index')
            ->call('confirmDelete', $target->id, 'force')
            ->assertStatus(403);

        $this->assertDatabaseHas('users', ['id' => $target->id]);
    }
}
