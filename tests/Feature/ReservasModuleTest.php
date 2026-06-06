<?php

namespace Tests\Feature;

use App\Enums\RecurrenceFrequency;
use App\Enums\ReservationStatus;
use App\Enums\SpaceStatus;
use App\Exceptions\ReservationConflictException;
use App\Models\Company;
use App\Models\Espacio;
use App\Models\Reservation;
use App\Models\SpaceBlock;
use App\Models\Sucursal;
use App\Models\User;
use App\Services\Reservation\ReservationService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class ReservasModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
    }

    protected function context(string $role = 'recepcion'): array
    {
        $company = Company::factory()->create();
        $branch = Sucursal::factory()->create(['company_id' => $company->id]);
        $space = Espacio::factory()->create(['sucursal_id' => $branch->id]);
        $user = User::factory()->create(['company_id' => $company->id, 'role' => $role]);

        return compact('company', 'branch', 'space', 'user');
    }

    protected function payload(array $c, string $start, string $end, array $extra = []): array
    {
        return array_merge([
            'company_id' => $c['company']->id,
            'branch_id' => $c['branch']->id,
            'space_id' => $c['space']->id,
            'reserved_by_user_id' => $c['user']->id,
            'start_at' => $start,
            'end_at' => $end,
        ], $extra);
    }

    public function test_create_reservation_records_initial_history(): void
    {
        $c = $this->context();
        $r = app(ReservationService::class)->create($this->payload($c, '2026-07-06 10:00', '2026-07-06 11:00'));

        $this->assertEquals(ReservationStatus::Pendiente, $r->status);
        $this->assertEquals(1, $r->statusHistory()->count());
    }

    public function test_overlapping_reservation_is_rejected(): void
    {
        $c = $this->context();
        $svc = app(ReservationService::class);
        $svc->create($this->payload($c, '2026-07-06 10:00', '2026-07-06 11:00'));

        $this->expectException(ReservationConflictException::class);
        $svc->create($this->payload($c, '2026-07-06 10:30', '2026-07-06 11:30'));
    }

    public function test_adjacent_reservation_is_allowed(): void
    {
        $c = $this->context();
        $svc = app(ReservationService::class);
        $svc->create($this->payload($c, '2026-07-06 10:00', '2026-07-06 11:00'));
        $second = $svc->create($this->payload($c, '2026-07-06 11:00', '2026-07-06 12:00'));

        $this->assertNotNull($second->id);
    }

    public function test_reservation_conflicting_with_block_is_rejected(): void
    {
        $c = $this->context();
        SpaceBlock::create([
            'company_id' => $c['company']->id,
            'espacio_id' => $c['space']->id,
            'start_at' => '2026-07-06 09:00',
            'end_at' => '2026-07-06 12:00',
            'reason' => 'Mantenimiento',
        ]);

        $this->expectException(ReservationConflictException::class);
        app(ReservationService::class)->create($this->payload($c, '2026-07-06 10:00', '2026-07-06 11:00'));
    }

    public function test_reservation_outside_operating_hours_is_rejected(): void
    {
        $c = $this->context();
        $start = Carbon::parse('2026-07-06 07:00');
        $c['space']->schedules()->create(['day_of_week' => $start->dayOfWeek, 'open_time' => '09:00', 'close_time' => '18:00']);

        $this->expectException(ReservationConflictException::class);
        app(ReservationService::class)->create($this->payload($c, '2026-07-06 07:00', '2026-07-06 08:00'));
    }

    public function test_reservation_within_operating_hours_is_allowed(): void
    {
        $c = $this->context();
        $start = Carbon::parse('2026-07-06 10:00');
        $c['space']->schedules()->create(['day_of_week' => $start->dayOfWeek, 'open_time' => '09:00', 'close_time' => '18:00']);

        $r = app(ReservationService::class)->create($this->payload($c, '2026-07-06 10:00', '2026-07-06 11:00'));
        $this->assertNotNull($r->id);
    }

    public function test_reservation_shorter_than_minimum_is_rejected(): void
    {
        $c = $this->context();
        $c['space']->update(['min_booking_minutes' => 60]);

        $this->expectException(ReservationConflictException::class);
        app(ReservationService::class)->create($this->payload($c, '2026-07-06 10:00', '2026-07-06 10:30'));
    }

    public function test_reservation_in_maintenance_space_is_rejected(): void
    {
        $c = $this->context();
        $c['space']->update(['status' => SpaceStatus::Mantenimiento->value]);

        $this->expectException(ReservationConflictException::class);
        app(ReservationService::class)->create($this->payload($c, '2026-07-06 10:00', '2026-07-06 11:00'));
    }

    public function test_cancel_sets_status_reason_and_history(): void
    {
        $c = $this->context();
        $svc = app(ReservationService::class);
        $r = $svc->create($this->payload($c, '2026-07-06 10:00', '2026-07-06 11:00'));

        $svc->cancel($r, 'Paciente canceló', $c['user']->id);

        $r->refresh();
        $this->assertEquals(ReservationStatus::Cancelada, $r->status);
        $this->assertEquals('Paciente canceló', $r->cancel_reason);
        $this->assertEquals(2, $r->statusHistory()->count());
    }

    public function test_cancelled_slot_can_be_rebooked(): void
    {
        $c = $this->context();
        $svc = app(ReservationService::class);
        $r = $svc->create($this->payload($c, '2026-07-06 10:00', '2026-07-06 11:00'));
        $svc->cancel($r, 'Liberar', $c['user']->id);

        $again = $svc->create($this->payload($c, '2026-07-06 10:00', '2026-07-06 11:00'));
        $this->assertNotNull($again->id);
    }

    public function test_recurring_creates_multiple_and_skips_conflicts(): void
    {
        $c = $this->context();
        $svc = app(ReservationService::class);
        // Pre-existing reservation collides with the 2nd weekly occurrence.
        $svc->create($this->payload($c, '2026-07-13 10:00', '2026-07-13 11:00'));

        $result = $svc->createRecurring(
            $this->payload($c, '2026-07-06 10:00', '2026-07-06 11:00'),
            RecurrenceFrequency::Semanal, 1, 3
        );

        $this->assertCount(2, $result['created']);
        $this->assertCount(1, $result['skipped']);
    }

    public function test_client_cannot_access_reservations(): void
    {
        $client = User::factory()->create(['company_id' => Company::factory()->create()->id, 'role' => 'client']);
        $this->actingAs($client)->get(route('reservas.index'))->assertForbidden();
    }

    public function test_reception_can_access_reservations(): void
    {
        $c = $this->context('recepcion');
        $this->actingAs($c['user'])->get(route('reservas.index'))->assertOk();
    }

    public function test_auditor_cannot_create_reservations(): void
    {
        $auditor = User::factory()->create(['company_id' => Company::factory()->create()->id, 'role' => 'auditor']);
        $this->assertFalse($auditor->can('create', Reservation::class));
    }

    public function test_reception_creates_reservation_through_ui(): void
    {
        $c = $this->context('recepcion');

        Livewire::actingAs($c['user'])
            ->test('pages::reservas.index')
            ->call('create')
            ->set('spaceId', $c['space']->id)
            ->set('date', '2026-07-06')
            ->set('startTime', '10:00')
            ->set('endTime', '11:00')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('reservations', ['space_id' => $c['space']->id, 'status' => 'pendiente']);
    }

    public function test_overlapping_reservation_through_ui_shows_error(): void
    {
        $c = $this->context('recepcion');
        app(ReservationService::class)->create($this->payload($c, '2026-07-06 10:00', '2026-07-06 11:00'));

        Livewire::actingAs($c['user'])
            ->test('pages::reservas.index')
            ->call('create')
            ->set('spaceId', $c['space']->id)
            ->set('date', '2026-07-06')
            ->set('startTime', '10:30')
            ->set('endTime', '11:30')
            ->call('save')
            ->assertHasErrors('startTime');

        $this->assertEquals(1, Reservation::count());
    }

    public function test_admin_cannot_cancel_reservation_of_another_company(): void
    {
        $admin = User::factory()->admin()->create(['company_id' => Company::factory()->create()->id]);
        $foreign = Reservation::factory()->create();

        $this->assertFalse($admin->can('cancel', $foreign));
    }
}
