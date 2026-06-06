<?php

namespace App\Services\Reservation;

use App\Enums\RecurrenceFrequency;
use App\Enums\ReservationStatus;
use App\Exceptions\ReservationConflictException;
use App\Models\Espacio;
use App\Models\Reservation;
use App\Models\ReservationRecurrence;
use App\Models\SpaceBlock;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReservationService
{
    /**
     * Create a reservation after validating all booking rules.
     *
     * Required: company_id, branch_id, space_id, start_at, end_at, reserved_by_user_id.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ReservationConflictException
     */
    public function create(array $data): Reservation
    {
        $space = Espacio::findOrFail($data['space_id']);
        $start = Carbon::parse($data['start_at']);
        $end = Carbon::parse($data['end_at']);

        $this->assertValidSlot($space, $start, $end);

        return DB::transaction(function () use ($data, $space, $start, $end) {
            // Re-check inside the transaction to avoid races.
            $this->assertNoConflict($space->id, $start, $end);

            $status = $data['status'] ?? ReservationStatus::Pendiente->value;

            $reservation = Reservation::create([
                'company_id' => $data['company_id'],
                'branch_id' => $data['branch_id'],
                'space_id' => $space->id,
                'service_id' => $data['service_id'] ?? null,
                'patient_id' => $data['patient_id'] ?? null,
                'patient_name' => $data['patient_name'] ?? null,
                'reserved_by_user_id' => $data['reserved_by_user_id'] ?? null,
                'responsible_user_id' => $data['responsible_user_id'] ?? null,
                'recurrence_id' => $data['recurrence_id'] ?? null,
                'start_at' => $start,
                'end_at' => $end,
                'status' => $status,
                'reason' => $data['reason'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            $this->recordHistory($reservation, null, $reservation->status, $data['reserved_by_user_id'] ?? null, 'Reserva creada');

            return $reservation;
        });
    }

    /**
     * Generate a series of recurring reservations. Occurrences that conflict
     * are skipped and reported.
     *
     * @param  array<string, mixed>  $data
     * @return array{recurrence: ReservationRecurrence, created: array<int, Reservation>, skipped: array<int, string>}
     */
    public function createRecurring(array $data, RecurrenceFrequency $frequency, int $interval = 1, int $occurrences = 1): array
    {
        $recurrence = ReservationRecurrence::create([
            'company_id' => $data['company_id'],
            'frequency' => $frequency->value,
            'interval' => $interval,
            'occurrences' => $occurrences,
        ]);

        $start = Carbon::parse($data['start_at']);
        $end = Carbon::parse($data['end_at']);
        $created = [];
        $skipped = [];

        for ($i = 0; $i < $occurrences; $i++) {
            $occStart = $frequency->advance($start, $interval * $i);
            $occEnd = $frequency->advance($end, $interval * $i);

            try {
                $created[] = $this->create(array_merge($data, [
                    'start_at' => $occStart,
                    'end_at' => $occEnd,
                    'recurrence_id' => $recurrence->id,
                ]));
            } catch (ReservationConflictException $e) {
                $skipped[] = $occStart->format('Y-m-d H:i').': '.$e->getMessage();
            }
        }

        return ['recurrence' => $recurrence, 'created' => $created, 'skipped' => $skipped];
    }

    /**
     * Change a reservation's schedule, re-validating availability.
     *
     * @throws ReservationConflictException
     */
    public function reschedule(Reservation $reservation, Carbon $start, Carbon $end, ?int $userId = null): Reservation
    {
        $space = $reservation->space;
        $this->assertValidSlot($space, $start, $end);
        $this->assertNoConflict($space->id, $start, $end, $reservation->id);

        $note = sprintf('Horario cambiado de %s a %s', $reservation->start_at->format('Y-m-d H:i'), $start->format('Y-m-d H:i'));
        $reservation->update(['start_at' => $start, 'end_at' => $end]);
        $this->recordHistory($reservation, $reservation->status, $reservation->status, $userId, $note);

        return $reservation;
    }

    public function confirm(Reservation $reservation, ?int $userId = null): Reservation
    {
        return $this->transitionTo($reservation, ReservationStatus::Confirmada, $userId);
    }

    public function cancel(Reservation $reservation, string $reason, ?int $userId = null): Reservation
    {
        $reservation->cancel_reason = $reason;
        $reservation->save();

        return $this->transitionTo($reservation, ReservationStatus::Cancelada, $userId, $reason);
    }

    public function complete(Reservation $reservation, ?int $userId = null): Reservation
    {
        return $this->transitionTo($reservation, ReservationStatus::Completada, $userId);
    }

    public function markNoShow(Reservation $reservation, ?int $userId = null): Reservation
    {
        return $this->transitionTo($reservation, ReservationStatus::NoAsistio, $userId);
    }

    /**
     * Whether the given slot is free for the space (no overlapping reservation
     * or block).
     */
    public function isAvailable(int $spaceId, Carbon $start, Carbon $end, ?int $exceptId = null): bool
    {
        $reservationClash = Reservation::query()
            ->where('space_id', $spaceId)
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
            ->whereIn('status', [
                ReservationStatus::Pendiente->value,
                ReservationStatus::Confirmada->value,
                ReservationStatus::Completada->value,
            ])
            ->where('start_at', '<', $end)
            ->where('end_at', '>', $start)
            ->exists();

        if ($reservationClash) {
            return false;
        }

        return ! SpaceBlock::query()
            ->where('espacio_id', $spaceId)
            ->where('start_at', '<', $end)
            ->where('end_at', '>', $start)
            ->exists();
    }

    /**
     * Validate space status, duration and operating hours.
     *
     * @throws ReservationConflictException
     */
    protected function assertValidSlot(Espacio $space, Carbon $start, Carbon $end): void
    {
        if (! $space->isBookable()) {
            throw new ReservationConflictException('El espacio no está disponible para reservas (inactivo o en mantenimiento).');
        }

        if ($end->lessThanOrEqualTo($start)) {
            throw new ReservationConflictException('La hora de fin debe ser posterior a la de inicio.');
        }

        $minutes = $start->diffInMinutes($end);

        if ($space->min_booking_minutes && $minutes < $space->min_booking_minutes) {
            throw new ReservationConflictException("La reserva debe durar al menos {$space->min_booking_minutes} minutos.");
        }

        if ($space->max_booking_minutes && $minutes > $space->max_booking_minutes) {
            throw new ReservationConflictException("La reserva no puede exceder {$space->max_booking_minutes} minutos.");
        }

        $this->assertWithinOperatingHours($space, $start, $end);
    }

    /**
     * If the space defines operating hours for the weekday, the reservation
     * must fall within one of them (same calendar day).
     *
     * @throws ReservationConflictException
     */
    protected function assertWithinOperatingHours(Espacio $space, Carbon $start, Carbon $end): void
    {
        $schedules = $space->schedules()->where('day_of_week', $start->dayOfWeek)->get();

        if ($schedules->isEmpty()) {
            return; // No operating hours defined -> unrestricted.
        }

        if (! $start->isSameDay($end)) {
            throw new ReservationConflictException('La reserva debe iniciar y terminar el mismo día.');
        }

        foreach ($schedules as $schedule) {
            $open = $start->copy()->setTimeFromTimeString($schedule->open_time);
            $close = $start->copy()->setTimeFromTimeString($schedule->close_time);

            if ($start->greaterThanOrEqualTo($open) && $end->lessThanOrEqualTo($close)) {
                return;
            }
        }

        throw new ReservationConflictException('La reserva está fuera del horario de operación del espacio.');
    }

    /**
     * @throws ReservationConflictException
     */
    protected function assertNoConflict(int $spaceId, Carbon $start, Carbon $end, ?int $exceptId = null): void
    {
        if (! $this->isAvailable($spaceId, $start, $end, $exceptId)) {
            throw new ReservationConflictException('El horario se cruza con otra reserva o un bloqueo del espacio.');
        }
    }

    protected function transitionTo(Reservation $reservation, ReservationStatus $to, ?int $userId, ?string $note = null): Reservation
    {
        $from = $reservation->status;
        $reservation->status = $to;
        $reservation->save();

        $this->recordHistory($reservation, $from, $to, $userId, $note);

        return $reservation;
    }

    protected function recordHistory(Reservation $reservation, ?ReservationStatus $from, ?ReservationStatus $to, ?int $userId, ?string $note): void
    {
        $reservation->statusHistory()->create([
            'from_status' => $from?->value,
            'to_status' => $to?->value,
            'note' => $note,
            'user_id' => $userId,
        ]);
    }
}
