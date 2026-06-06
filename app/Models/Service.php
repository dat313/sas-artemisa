<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['company_id', 'name', 'description', 'duration_minutes', 'active'])]
class Service extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'duration_minutes' => 'integer',
            'active' => 'boolean',
        ];
    }

    /** @return BelongsTo<Company, $this> */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /** Suggested supplies. @return HasMany<ServiceInventoryItem, $this> */
    public function supplyItems(): HasMany
    {
        return $this->hasMany(ServiceInventoryItem::class);
    }

    /** Suggested instruments. @return HasMany<ServiceInstrument, $this> */
    public function instrumentItems(): HasMany
    {
        return $this->hasMany(ServiceInstrument::class);
    }
}
