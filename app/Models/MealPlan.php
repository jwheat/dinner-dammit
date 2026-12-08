<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'household_id',
    'meal_date',
    'meal_type',
    'kind',
    'status',
    'notes',
    'is_locked',
    'eaten_at',
    'version',
    'created_by',
])]
class MealPlan extends Model
{
    /** @use HasFactory<MealPlanFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'meal_date' => 'date',
            'kind' => 'string',
            'status' => 'string',
            'is_locked' => 'boolean',
            'eaten_at' => 'datetime',
            'version' => 'integer',
        ];
    }

    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    /**
     * @return HasMany<MealPlanItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(MealPlanItem::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isEaten(): bool
    {
        return $this->status === 'eaten';
    }

    public function isSkipped(): bool
    {
        return $this->status === 'skipped';
    }

    public function isNoMeal(): bool
    {
        return $this->kind === 'no_meal';
    }

    public function isCompleted(): bool
    {
        // Eaten meals are the completed ones; skipped meals are decisions, not completions.
        return $this->status === 'eaten';
    }

    /**
     * Whether a move or replacement may touch this plan. Completed (eaten)
     * meals are immutable to ordinary scheduling operations.
     */
    public function canBeMoved(): bool
    {
        return ! $this->isCompleted();
    }

    /**
     * @return array<int, string>
     */
    public function dishNames(): array
    {
        return $this->items()
            ->orderBy('position')
            ->pluck('name_snapshot')
            ->all();
    }

    /**
     * @param  Builder<MealPlan>  $query
     */
    public function scopeEaten(Builder $query): void
    {
        $query->where('status', 'eaten');
    }

    /**
     * @param  Builder<MealPlan>  $query
     */
    public function scopeForHousehold(Builder $query, Household $household): void
    {
        $query->where('household_id', $household->getKey());
    }
}
