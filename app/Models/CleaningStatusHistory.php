<?php

namespace App\Models;

use App\Enums\CleaningCardStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['company_id', 'cleaning_card_id', 'previous_status', 'new_status', 'changed_by_user_id', 'notes'])]
class CleaningStatusHistory extends Model
{
    protected $table = 'cleaning_status_history';

    protected function casts(): array
    {
        return [
            'previous_status' => CleaningCardStatus::class,
            'new_status' => CleaningCardStatus::class,
        ];
    }

    /** @return BelongsTo<CleaningCard, $this> */
    public function cleaningCard(): BelongsTo
    {
        return $this->belongsTo(CleaningCard::class);
    }

    /** @return BelongsTo<User, $this> */
    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by_user_id');
    }
}
