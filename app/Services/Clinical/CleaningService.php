<?php

namespace App\Services\Clinical;

use App\Enums\CleaningCardStatus;
use App\Enums\InstrumentStatus;
use App\Models\CleaningCard;
use App\Models\Instrument;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CleaningService
{
    /**
     * Take the card and start the cleaning process.
     */
    public function startCleaning(CleaningCard $card, int $userId): CleaningCard
    {
        if (! in_array($card->status, [CleaningCardStatus::PendienteLimpieza, CleaningCardStatus::PendienteRevision], true)) {
            throw new RuntimeException('La tarjeta no está pendiente de limpieza.');
        }

        return DB::transaction(function () use ($card, $userId) {
            $card->cleaning_responsible_user_id = $userId;
            $card->cleaning_started_at = Carbon::now();
            $this->transition($card, CleaningCardStatus::EnLimpieza, $userId, 'Inicio de limpieza');

            $this->setInstrumentsStatus($card, InstrumentStatus::EnLimpieza);
            $card->items()->update(['status' => InstrumentStatus::EnLimpieza->value]);

            return $card;
        });
    }

    /**
     * Complete the cleaning step.
     */
    public function completeCleaning(CleaningCard $card, int $userId, ?string $notes = null): CleaningCard
    {
        if ($card->status !== CleaningCardStatus::EnLimpieza) {
            throw new RuntimeException('La tarjeta no está en limpieza.');
        }
        if ($card->cleaning_responsible_user_id === null) {
            throw new RuntimeException('No se puede cerrar la limpieza sin responsable.');
        }
        if ($card->items()->count() === 0) {
            throw new RuntimeException('No se puede completar una tarjeta sin instrumental.');
        }

        return DB::transaction(function () use ($card, $userId, $notes) {
            $card->cleaning_finished_at = Carbon::now();
            if ($notes) {
                $card->cleaning_notes = $notes;
            }
            $this->transition($card, CleaningCardStatus::LimpiezaCompletada, $userId, 'Limpieza completada');

            // Instruments that do not require sterilization return to available now.
            foreach ($card->items()->with('instrument')->get() as $item) {
                $instrument = $item->instrument;
                if ($instrument && ! $instrument->requires_sterilization) {
                    $instrument->update(['status' => InstrumentStatus::Disponible->value]);
                    $item->update(['status' => InstrumentStatus::Disponible->value]);
                }
            }

            return $card;
        });
    }

    /**
     * Complete sterilization: instruments requiring it become sterilized.
     */
    public function completeSterilization(CleaningCard $card, int $userId): CleaningCard
    {
        if ($card->status !== CleaningCardStatus::LimpiezaCompletada) {
            throw new RuntimeException('La tarjeta debe tener la limpieza completada primero.');
        }

        return DB::transaction(function () use ($card, $userId) {
            $this->transition($card, CleaningCardStatus::EsterilizacionCompletada, $userId, 'Esterilización completada');

            foreach ($card->items()->with('instrument')->get() as $item) {
                $instrument = $item->instrument;
                if ($instrument && $instrument->requires_sterilization) {
                    $instrument->update(['status' => InstrumentStatus::Esterilizado->value]);
                    $item->update(['status' => InstrumentStatus::Esterilizado->value]);
                }
            }

            return $card;
        });
    }

    public function reject(CleaningCard $card, int $userId, string $reason): CleaningCard
    {
        return DB::transaction(function () use ($card, $userId, $reason) {
            $this->transition($card, CleaningCardStatus::Rechazada, $userId, $reason);
            $this->setInstrumentsStatus($card, InstrumentStatus::Disponible);

            return $card;
        });
    }

    public function cancel(CleaningCard $card, int $userId, string $reason): CleaningCard
    {
        return DB::transaction(function () use ($card, $userId, $reason) {
            $this->transition($card, CleaningCardStatus::Cancelada, $userId, $reason);
            $this->setInstrumentsStatus($card, InstrumentStatus::Disponible);

            return $card;
        });
    }

    /**
     * Report one of the card's instruments as damaged.
     */
    public function reportDamaged(CleaningCard $card, int $instrumentId, int $userId, ?string $notes = null): void
    {
        DB::transaction(function () use ($card, $instrumentId, $userId, $notes) {
            Instrument::whereKey($instrumentId)->update(['status' => InstrumentStatus::Danado->value]);
            $card->items()->where('instrument_id', $instrumentId)
                ->update(['status' => InstrumentStatus::Danado->value, 'notes' => $notes]);

            $card->processLogs()->create([
                'company_id' => $card->company_id,
                'action_type' => 'instrument_damaged',
                'description' => 'Instrumento #'.$instrumentId.' reportado como dañado'.($notes ? ': '.$notes : ''),
                'user_id' => $userId,
            ]);
        });
    }

    /**
     * Transition the card status, recording history and a process log.
     */
    protected function transition(CleaningCard $card, CleaningCardStatus $to, int $userId, ?string $note): void
    {
        $from = $card->status;
        $card->status = $to;
        $card->save();

        $card->statusHistory()->create([
            'company_id' => $card->company_id,
            'previous_status' => $from->value,
            'new_status' => $to->value,
            'changed_by_user_id' => $userId,
            'notes' => $note,
        ]);
        $card->processLogs()->create([
            'company_id' => $card->company_id,
            'action_type' => 'status_change',
            'description' => $from->label().' → '.$to->label(),
            'user_id' => $userId,
        ]);
    }

    protected function setInstrumentsStatus(CleaningCard $card, InstrumentStatus $status): void
    {
        $ids = $card->items()->pluck('instrument_id')->all();
        if ($ids) {
            Instrument::whereIn('id', $ids)->update(['status' => $status->value]);
        }
    }
}
