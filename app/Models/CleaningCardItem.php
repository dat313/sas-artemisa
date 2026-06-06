<?php

namespace App\Models;

use App\Enums\InstrumentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['company_id', 'cleaning_card_id', 'instrument_id', 'quantity', 'status', 'notes'])]
class CleaningCardItem extends Model
{
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'status' => InstrumentStatus::class,
        ];
    }

    /** @return BelongsTo<CleaningCard, $this> */
    public function cleaningCard(): BelongsTo
    {
        return $this->belongsTo(CleaningCard::class);
    }

    /** @return BelongsTo<Instrument, $this> */
    public function instrument(): BelongsTo
    {
        return $this->belongsTo(Instrument::class);
    }
}
