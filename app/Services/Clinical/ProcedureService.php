<?php

namespace App\Services\Clinical;

use App\Enums\CleaningCardStatus;
use App\Enums\InstrumentStatus;
use App\Enums\MovementType;
use App\Models\CleaningCard;
use App\Models\Instrument;
use App\Models\Reservation;
use App\Services\Inventory\StockService;
use App\Services\Reservation\ReservationService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ProcedureService
{
    public function __construct(
        protected StockService $stock = new StockService,
    ) {}

    /**
     * Complete a procedure: consume supplies from inventory, record used
     * instruments, generate a cleaning card (only if instruments were used),
     * and mark the reservation as completed.
     *
     * @param  array<int, array{instrument_id:int, quantity:int, notes?:string}>  $instruments
     * @param  array<int, array{product_id:int, quantity:float, batch_id?:int|null}>  $supplies
     * @return array{reservation: Reservation, card: ?CleaningCard}
     *
     * @throws RuntimeException when an instrument is unusable or stock is insufficient.
     */
    public function complete(Reservation $reservation, array $instruments, array $supplies, int $userId, ?string $procedureNotes = null): array
    {
        // Validate instruments are usable before touching anything.
        $instrumentModels = [];
        foreach ($instruments as $line) {
            $instrument = Instrument::findOrFail($line['instrument_id']);
            if (! $instrument->status->canBeUsed()) {
                throw new RuntimeException("El instrumental '{$instrument->name}' no puede usarse (estado: {$instrument->status->label()}).");
            }
            $instrumentModels[$instrument->id] = $instrument;
        }

        return DB::transaction(function () use ($reservation, $instruments, $supplies, $userId, $procedureNotes, $instrumentModels) {
            // 1. Consume supplies -> inventory movements (uso_reserva).
            $supplyMovements = [];
            foreach ($supplies as $line) {
                if ((float) $line['quantity'] <= 0) {
                    continue;
                }
                $movement = $this->stock->applyMovement([
                    'company_id' => $reservation->company_id,
                    'branch_id' => $reservation->branch_id,
                    'product_id' => $line['product_id'],
                    'batch_id' => $line['batch_id'] ?? null,
                    'reservation_id' => $reservation->id,
                    'movement_type' => MovementType::UsoReserva,
                    'quantity' => $line['quantity'],
                    'reason' => 'Consumo en procedimiento (reserva #'.$reservation->id.')',
                    'user_id' => $userId,
                ]);
                $supplyMovements[] = ['line' => $line, 'movement' => $movement];
            }

            // 2. Record confirmed instruments on the reservation.
            foreach ($instruments as $line) {
                $reservation->instruments()->create([
                    'company_id' => $reservation->company_id,
                    'instrument_id' => $line['instrument_id'],
                    'quantity_used' => $line['quantity'] ?? 1,
                    'confirmed_by_user_id' => $userId,
                    'notes' => $line['notes'] ?? null,
                ]);
            }

            // 3. Complete the reservation (+ status history) via the reservation service.
            app(ReservationService::class)->complete($reservation, $userId);

            // 4. Generate a cleaning card only if instruments were used.
            $card = null;
            if (! empty($instruments)) {
                $card = CleaningCard::create([
                    'company_id' => $reservation->company_id,
                    'branch_id' => $reservation->branch_id,
                    'reservation_id' => $reservation->id,
                    'service_id' => $reservation->service_id,
                    'patient_id' => $reservation->patient_id,
                    'procedure_responsible_user_id' => $reservation->responsible_user_id,
                    'registered_by_user_id' => $userId,
                    'card_number' => 'TMP-'.uniqid(),
                    'status' => CleaningCardStatus::PendienteLimpieza->value,
                    'procedure_finished_at' => Carbon::now(),
                    'procedure_notes' => $procedureNotes,
                ]);
                $card->update(['card_number' => 'TL-'.str_pad((string) $card->id, 6, '0', STR_PAD_LEFT)]);

                foreach ($instruments as $line) {
                    $card->items()->create([
                        'company_id' => $reservation->company_id,
                        'instrument_id' => $line['instrument_id'],
                        'quantity' => $line['quantity'] ?? 1,
                        'status' => InstrumentStatus::PendienteLimpieza->value,
                        'notes' => $line['notes'] ?? null,
                    ]);

                    // Used instruments go to "pendiente de limpieza".
                    $instrumentModels[$line['instrument_id']]->update([
                        'status' => InstrumentStatus::PendienteLimpieza->value,
                    ]);
                }

                foreach ($supplyMovements as $sm) {
                    $card->supplies()->create([
                        'company_id' => $reservation->company_id,
                        'product_id' => $sm['line']['product_id'],
                        'batch_id' => $sm['line']['batch_id'] ?? null,
                        'quantity_used' => $sm['line']['quantity'],
                        'inventory_movement_id' => $sm['movement']->id,
                    ]);
                }

                $card->statusHistory()->create([
                    'company_id' => $reservation->company_id,
                    'previous_status' => null,
                    'new_status' => CleaningCardStatus::PendienteLimpieza->value,
                    'changed_by_user_id' => $userId,
                    'notes' => 'Tarjeta generada al completar el procedimiento',
                ]);
                $card->processLogs()->create([
                    'company_id' => $reservation->company_id,
                    'action_type' => 'created',
                    'description' => 'Tarjeta de limpieza generada',
                    'user_id' => $userId,
                ]);
            }

            return ['reservation' => $reservation->refresh(), 'card' => $card];
        });
    }
}
