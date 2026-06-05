<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
    }

    public function test_super_without_company_always_has_access(): void
    {
        $super = User::factory()->super()->create();

        $this->assertTrue($super->hasActiveAccess());
    }

    public function test_user_loses_access_when_company_is_logically_deleted(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);

        $this->assertTrue($user->hasActiveAccess());

        $company->delete(); // borrado lógico (desactivar)

        $this->assertFalse($user->fresh()->hasActiveAccess());
    }

    public function test_user_loses_access_when_company_is_inactive(): void
    {
        $company = Company::factory()->create(['active' => false]);
        $user = User::factory()->create(['company_id' => $company->id]);

        $this->assertFalse($user->fresh()->hasActiveAccess());
    }

    public function test_user_regains_access_when_company_is_restored(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);

        $company->delete();
        $this->assertFalse($user->fresh()->hasActiveAccess());

        $company->restore();
        $this->assertTrue($user->fresh()->hasActiveAccess());
    }

    public function test_authenticated_user_is_logged_out_when_company_is_deactivated(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);

        $company->delete();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_user_of_deactivated_company_cannot_log_in(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create([
            'company_id' => $company->id,
            'password' => 'password',
        ]);

        $company->delete();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_user_of_active_company_can_log_in(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create([
            'company_id' => $company->id,
            'password' => 'password',
        ]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($user);
    }
}
