<?php

namespace App\Models;

use App\Enums\MealType;
use App\Enums\MenuItemCategory;
use Database\Factories\MenuItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'household_id',
    'created_by',
    'name',
    'description',
    'category',
    'estimated_minutes',
    'is_favorite',
    'archived_at',
    'version',
])]
class MenuItem extends Model
{
    /** @use HasFactory<MenuItemFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => MenuItemCategory::class,
            'estimated_minutes' => 'integer',
            'is_favorite' => 'boolean',
            'archived_at' => 'datetime',
            'version' => 'integer',
        ];
    }

    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<MenuItemMealType, $this>
     */
    public function mealTypeAssignments(): HasMany
    {
        return $this->hasMany(MenuItemMealType::class);
    }

    /**
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    /**
     * @param  Builder<MenuItem>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('archived_at');
    }

    /**
     * @param  Builder<MenuItem>  $query
     */
    public function scopeArchived(Builder $query): void
    {
        $query->whereNotNull('archived_at');
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    /**
     * Comparison key for the duplicate warning. Case and spacing are ignored;
     * names are never forced to be unique.
     */
    public static function normalizeName(string $name): string
    {
        return mb_strtolower(preg_replace('/\s+/u', ' ', trim($name)) ?? '');
    }

    /**
     * @return array<int, string>
     */
    public function mealTypeValues(): array
    {
        return $this->mealTypeAssignments
            ->pluck('meal_type')
            ->sortBy(fn (string $value): int => (int) array_search($value, MealType::values(), true))
            ->values()
            ->all();
    }
}
