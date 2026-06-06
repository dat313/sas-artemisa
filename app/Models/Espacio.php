<?php

namespace App\Models;

use App\Enums\RentalType;
use App\Enums\SpaceStatus;
use Database\Factories\EspacioFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'sucursal_id', 'space_type_id', 'name', 'description', 'equipment',
    'rental_type', 'price_hour', 'price_day', 'capacity',
    'min_booking_minutes', 'max_booking_minutes', 'active', 'status', 'calendar_color',
])]
class Espacio extends Model
{
    /** @use HasFactory<EspacioFactory> */
    use HasFactory, SoftDeletes;

    /**
     * The table associated with the model.
     */
    protected $table = 'espacios';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rental_type' => RentalType::class,
            'price_hour' => 'decimal:2',
            'price_day' => 'decimal:2',
            'capacity' => 'integer',
            'min_booking_minutes' => 'integer',
            'max_booking_minutes' => 'integer',
            'active' => 'boolean',
            'status' => SpaceStatus::class,
        ];
    }

    /**
     * Whether the space can currently accept reservations.
     */
    public function isBookable(): bool
    {
        return $this->active && $this->status === SpaceStatus::Activo;
    }

    /**
     * The branch (local) this space belongs to.
     *
     * @return BelongsTo<Sucursal, $this>
     */
    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class);
    }

    /**
     * Staff assigned to this space, with their dedication (total/parcial).
     *
     * @return BelongsToMany<User, $this>
     */
    public function staff(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'espacio_user')
            ->withPivot('dedication')
            ->withTimestamps();
    }

    /** @return BelongsTo<SpaceType, $this> */
    public function spaceType(): BelongsTo
    {
        return $this->belongsTo(SpaceType::class, 'space_type_id');
    }

    /** @return HasMany<SpaceSchedule, $this> */
    public function schedules(): HasMany
    {
        return $this->hasMany(SpaceSchedule::class);
    }

    /** @return HasMany<SpaceBlock, $this> */
    public function blocks(): HasMany
    {
        return $this->hasMany(SpaceBlock::class);
    }

    /** @return HasMany<Reservation, $this> */
    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'space_id');
    }
}
