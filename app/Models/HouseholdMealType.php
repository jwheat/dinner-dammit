<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pivot-style rows for the household_meal_types table.
 *
 * The table uses a composite primary key, so this model is only used for
 * reads and relationship queries; writes go through query builders.
 */
#[Fillable(['household_id', 'meal_type'])]
class HouseholdMealType extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $table = 'household_meal_types';

    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }
}
