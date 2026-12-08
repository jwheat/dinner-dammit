<?php

namespace App\Models;

use App\Enums\HouseholdRole;
use Database\Factories\HouseholdFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
