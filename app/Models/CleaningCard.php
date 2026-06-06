<?php

namespace App\Models;

use App\Enums\CleaningCardStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'company_id', 'branch_id', 'reservation_id', 'service_id', 'patient_id',
    'procedure_responsible_user_id', 'registered_by_user_id', 'cleaning_responsible_user_id',
    'card_number', 'status', 'procedure_finished_at', 'cleaning_started_at', 'cleaning_finished_at',
    'procedure_notes', 'cleaning_notes',
])]
class CleaningCard extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => CleaningCardStatus::class,
            'procedure_finished_at' => 'datetime',
            'cleaning_started_at' => 'datetime',
            'cleaning_finished_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Company, $this> */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /** @return BelongsTo<Sucursal, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class, 'branch_id');
    }

    /** @return BelongsTo<Reservation, $this> */
    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    /** @return BelongsTo<Service, $this> */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /** @return BelongsTo<User, $this> */
    public function procedureResponsible(): BelongsTo
    {
        return $this->belongsTo(User::class, 'procedure_responsible_user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function cleaningResponsible(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cleaning_responsible_user_id');
    }

    /** @return HasMany<CleaningCardItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(CleaningCardItem::class);
    }

    /** @return HasMany<CleaningCardSupply, $this> */
    public function supplies(): HasMany
    {
        return $this->hasMany(CleaningCardSupply::class);
    }

    /** @return HasMany<CleaningStatusHistory, $this> */
    public function statusHistory(): HasMany
    {
        return $this->hasMany(CleaningStatusHistory::class)->latest('id');
    }

    /** @return HasMany<CleaningProcessLog, $this> */
    public function processLogs(): HasMany
    {
        return $this->hasMany(CleaningProcessLog::class)->latest('id');
    }
}
