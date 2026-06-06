<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['company_id', 'cleaning_card_id', 'action_type', 'description', 'user_id'])]
class CleaningProcessLog extends Model
{
    /** @return BelongsTo<CleaningCard, $this> */
    public function cleaningCard(): BelongsTo
    {
        return $this->belongsTo(CleaningCard::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
