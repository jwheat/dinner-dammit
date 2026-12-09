<?php

namespace App\Models;

use Database\Factories\HouseholdPreferenceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Version-protected planning aggregate. Preferences and planner exclusions
 * share this row's version, so a stale write to either surface is rejected
 * rather than silently overwriting another Kitchen member's changes.
 */
#[Fillable([
    'household_id',
    'default_duration',
    'repeat_days',
    'prefer_quick_weekdays',
    'prefer_variety',
    'prefer_favorites',
    'include_leftovers',
    'version',
])]
class HouseholdPreference extends Model
{
    /** @use HasFactory<HouseholdPreferenceFactory> */
    use HasFactory;

    protected $table = 'household_preferences';

    protected $primaryKey = 'household_id';

    public $incrementing = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'default_duration' => 'integer',
            'repeat_days' => 'integer',
            'prefer_quick_weekdays' => 'boolean',
            'prefer_variety' => 'boolean',
            'prefer_favorites' => 'boolean',
            'include_leftovers' => 'boolean',
            'version' => 'integer',
        ];
    }

    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class, 'household_id');
    }
}
