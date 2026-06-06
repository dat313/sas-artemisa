<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['espacio_id', 'day_of_week', 'open_time', 'close_time'])]
class SpaceSchedule extends Model
{
    protected function casts(): array
    {
        return ['day_of_week' => 'integer'];
    }

    /** @return BelongsTo<Espacio, $this> */
    public function espacio(): BelongsTo
    {
        return $this->belongsTo(Espacio::class);
    }
}
