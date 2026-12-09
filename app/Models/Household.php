<?php

namespace App\Models;

use App\Enums\HouseholdRole;
use App\Enums\MealType;
use Database\Factories\HouseholdFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\Pivot;

#[Fillable(['name', 'timezone'])]
class Household extends Model
{
    /** @use HasFactory<HouseholdFactory> */
    use HasFactory;

    /**
     * @return BelongsToMany<User, $this, Pivot>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * @return HasMany<HouseholdInvitation, $this>
     */
    public function invitations(): HasMany
    {
        return $this->hasMany(HouseholdInvitation::class);
    }

    /**
     * @return HasMany<HouseholdInvitation, $this>
     */
    public function pendingInvitations(): HasMany
    {
        return $this->invitations()->pending();
    }

    /**
     * @return HasMany<MenuItem, $this>
     */
    public function menuItems(): HasMany
    {
        return $this->hasMany(MenuItem::class);
    }

    /**
     * @return HasMany<Tag, $this>
     */
    public function tags(): HasMany
    {
        return $this->hasMany(Tag::class);
    }

    /**
     * @return HasMany<HouseholdMealType, $this>
     */
    public function mealTypes(): HasMany
    {
        return $this->hasMany(HouseholdMealType::class);
    }

    /**
     * @return HasMany<MealPlan, $this>
     */
    public function mealPlans(): HasMany
    {
        return $this->hasMany(MealPlan::class);
    }

    /**
     * @return HasOne<HouseholdPreference, $this>
     */
    public function preferences(): HasOne
    {
        return $this->hasOne(HouseholdPreference::class, 'household_id');
    }

    /**
     * Menu ideas the planner must never suggest.
     *
     * @return BelongsToMany<MenuItem, $this, Pivot>
     */
    public function excludedMenuItems(): BelongsToMany
    {
        return $this->belongsToMany(MenuItem::class, 'household_excluded_menu_items')
            ->withTimestamps();
    }

    /**
     * Tags whose menu ideas the planner must never suggest.
     *
     * @return BelongsToMany<Tag, $this, Pivot>
     */
    public function excludedTags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'household_excluded_tags')
            ->withTimestamps();
    }

    /**
     * Meal types this household plans with. Dinner is the fallback when a
     * household has no explicit settings yet.
     *
     * @return array<int, string>
     */
    public function enabledMealTypeValues(): array
    {
        $values = $this->mealTypes
            ->pluck('meal_type')
            ->all();

        return $values === [] ? [MealType::Dinner->value] : $this->sortMealTypes($values);
    }

    /**
     * @param  array<int, string>  $values
     * @return array<int, string>
     */
    private function sortMealTypes(array $values): array
    {
        return array_values(array_filter(
            MealType::values(),
            fn (string $value): bool => in_array($value, $values, true),
        ));
    }

    public function owner(): ?User
    {
        return $this->members()
            ->wherePivot('role', HouseholdRole::Owner->value)
            ->first();
    }

    public function hasMember(User $user): bool
    {
        return $this->members()->whereKey($user->getKey())->exists();
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->members()
            ->whereKey($user->getKey())
            ->wherePivot('role', HouseholdRole::Owner->value)
            ->exists();
    }

    public function roleFor(User $user): ?HouseholdRole
    {
        $membership = $this->members()->whereKey($user->getKey())->first();

        return $membership === null
            ? null
            : HouseholdRole::tryFrom((string) $membership->pivot->role);
    }
}
