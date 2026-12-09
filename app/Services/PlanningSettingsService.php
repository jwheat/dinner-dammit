<?php

namespace App\Services;

use App\Models\Household;
use App\Models\HouseholdPreference;
use Illuminate\Support\Facades\DB;

/**
 * Planning preferences and exclusions share one version-protected aggregate
 * (DECISIONS.md §8): the preference row's integer version guards both surfaces,
 * and related exclusion rows carry no independent versions.
 */
class PlanningSettingsService
{
    /** @var array<int, int> */
    public const DURATIONS = [7, 14, 30];

    /** @var array<int, int> */
    public const REPEAT_WINDOWS = [0, 7, 14, 30];

    /**
     * @return array<int, array{value: int, label: string}>
     */
    public static function durationOptions(): array
    {
        return array_map(fn (int $days): array => [
            'value' => $days,
            'label' => "{$days} days",
        ], self::DURATIONS);
    }

    /**
     * @return array<int, array{value: int, label: string}>
     */
    public static function repeatWindowOptions(): array
    {
        return array_map(fn (int $days): array => [
            'value' => $days,
            'label' => $days === 0 ? 'No repeat limit' : "{$days} days",
        ], self::REPEAT_WINDOWS);
    }

    /**
     * @var array<string, mixed>
     */
    private const DEFAULTS = [
        'default_duration' => 7,
        'repeat_days' => 14,
        'prefer_quick_weekdays' => true,
        'prefer_variety' => true,
        'prefer_favorites' => true,
        'include_leftovers' => false,
        'version' => 1,
    ];

    /**
     * The aggregate always exists for a household; this guards against a row
     * created before the preferences migration (or by a test factory).
     */
    public function preferences(Household $household): HouseholdPreference
    {
        $preference = HouseholdPreference::query()->find($household->getKey());

        if ($preference !== null) {
            return $preference;
        }

        return HouseholdPreference::query()->create([
            'household_id' => $household->getKey(),
            ...self::DEFAULTS,
        ]);
    }

    /**
     * @return array<int, int>
     */
    public function excludedMenuItemIds(Household $household): array
    {
        return $household->excludedMenuItems()
            ->pluck('menu_items.id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();
    }

    /**
     * @return array<int, int>
     */
    public function excludedTagIds(Household $household): array
    {
        return $household->excludedTags()
            ->pluck('tags.id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();
    }

    /**
     * Returns null when the submitted version is stale so the caller can offer
     * a reload instead of overwriting another member's changes.
     *
     * @param  array<string, mixed>  $data
     */
    public function updatePreferences(Household $household, array $data, int $version): ?HouseholdPreference
    {
        $this->preferences($household);

        return DB::transaction(function () use ($household, $data, $version): ?HouseholdPreference {
            $current = HouseholdPreference::query()
                ->lockForUpdate()
                ->find($household->getKey());

            if ($current === null || $current->version !== $version) {
                return null;
            }

            $current->forceFill([
                'default_duration' => (int) $data['default_duration'],
                'repeat_days' => (int) $data['repeat_days'],
                'prefer_quick_weekdays' => (bool) $data['prefer_quick_weekdays'],
                'prefer_variety' => (bool) $data['prefer_variety'],
                'prefer_favorites' => (bool) $data['prefer_favorites'],
                'include_leftovers' => (bool) $data['include_leftovers'],
                'version' => $current->version + 1,
            ])->save();

            return $current;
        });
    }

    /**
     * @param  array<int, int>  $menuItemIds
     * @param  array<int, int>  $tagIds
     */
    public function updateExclusions(Household $household, array $menuItemIds, array $tagIds, int $version): bool
    {
        $this->preferences($household);

        return DB::transaction(function () use ($household, $menuItemIds, $tagIds, $version): bool {
            $current = HouseholdPreference::query()
                ->lockForUpdate()
                ->find($household->getKey());

            if ($current === null || $current->version !== $version) {
                return false;
            }

            DB::table('household_excluded_menu_items')
                ->where('household_id', $household->getKey())
                ->whereNotIn('menu_item_id', $menuItemIds ?: [0])
                ->delete();

            foreach (array_unique($menuItemIds) as $menuItemId) {
                DB::table('household_excluded_menu_items')->insertOrIgnore([
                    'household_id' => $household->getKey(),
                    'menu_item_id' => $menuItemId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('household_excluded_tags')
                ->where('household_id', $household->getKey())
                ->whereNotIn('tag_id', $tagIds ?: [0])
                ->delete();

            foreach (array_unique($tagIds) as $tagId) {
                DB::table('household_excluded_tags')->insertOrIgnore([
                    'household_id' => $household->getKey(),
                    'tag_id' => $tagId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // Exclusions are children of the same version-protected aggregate.
            $current->forceFill(['version' => $current->version + 1])->save();

            return true;
        });
    }
}
