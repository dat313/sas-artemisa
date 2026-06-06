<?php

namespace App\Models;

use App\Enums\ReservationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'company_id', 'branch_id', 'space_id', 'service_id', 'patient_id', 'patient_name',
    'reserved_by_user_id', 'responsible_user_id', 'recurrence_id',
    'start_at', 'end_at', 'status', 'reason', 'notes', 'cancel_reason',
])]
class Reservation extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'status' => ReservationStatus::class,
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

    /** @return BelongsTo<Espacio, $this> */
    public function space(): BelongsTo
    {
        return $this->belongsTo(Espacio::class, 'space_id');
    }

    /** @return BelongsTo<User, $this> */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'patient_id');
    }

    /** @return BelongsTo<User, $this> */
    public function reservedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reserved_by_user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function responsible(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_user_id');
    }

    /** @return BelongsTo<ReservationRecurrence, $this> */
    public function recurrence(): BelongsTo
    {
        return $this->belongsTo(ReservationRecurrence::class, 'recurrence_id');
    }

    /** @return HasMany<ReservationStatusHistory, $this> */
    public function statusHistory(): HasMany
    {
        return $this->hasMany(ReservationStatusHistory::class)->latest('id');
    }

    /** @return BelongsTo<Service, $this> */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /** @return HasMany<ReservationInstrument, $this> */
    public function instruments(): HasMany
    {
        return $this->hasMany(ReservationInstrument::class);
    }

    /** @return HasMany<CleaningCard, $this> */
    public function cleaningCards(): HasMany
    {
        return $this->hasMany(CleaningCard::class);
    }

    /**
     * Whether the reservation is still open (not cancelled/completed/no-show).
     */
    public function isOpen(): bool
    {
        return in_array($this->status, [ReservationStatus::Pendiente, ReservationStatus::Confirmada], true);
    }
}
