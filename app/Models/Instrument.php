<?php

namespace App\Models;

use App\Enums\InstrumentStatus;
use App\Enums\InstrumentType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'company_id', 'branch_id', 'category_id', 'name', 'internal_code', 'type',
    'quantity_available', 'status', 'requires_sterilization', 'estimated_cleaning_minutes', 'notes',
])]
class Instrument extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'type' => InstrumentType::class,
            'status' => InstrumentStatus::class,
            'quantity_available' => 'integer',
            'requires_sterilization' => 'boolean',
            'estimated_cleaning_minutes' => 'integer',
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

    /** @return BelongsTo<InstrumentCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(InstrumentCategory::class, 'category_id');
    }
}
