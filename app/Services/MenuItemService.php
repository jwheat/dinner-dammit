<?php

namespace App\Services;

use App\Enums\MealType;
use App\Enums\MenuItemCategory;
use App\Models\Household;
use App\Models\MenuItem;
use App\Models\Tag;
use App\Models\User;
use App\Support\StarterMenu;
use Illuminate\Support\Facades\DB;

class MenuItemService
{
    public function __construct(private StarterMenu $starters) {}

    /**
     * Create a menu item. Only the name is required; dinner and main are the
     * defaults, matching the quick-add contract in MVP.md.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, string>  $tagNames
     */
    public function create(Household $household, User $user, array $data, array $tagNames = []): MenuItem
    {
        return DB::transaction(function () use ($household, $user, $data, $tagNames): MenuItem {
            $item = $household->menuItems()->create([
                'created_by' => $user->getKey(),
                'name' => trim((string) $data['name']),
                'description' => $this->cleanDescription($data['description'] ?? null),
                'category' => $data['category'] ?? MenuItemCategory::Main,
                'estimated_minutes' => $data['estimated_minutes'] ?? null,
                'is_favorite' => (bool) ($data['is_favorite'] ?? false),
                'version' => 1,
            ]);

            $this->syncMealTypes($item, (array) ($data['meal_types'] ?? []));
            $this->syncTags($household, $item, $tagNames);

            return $item->refresh()->load(['mealTypeAssignments', 'tags']);
        });
    }

    /**
     * Update an item and bump its aggregate version atomically.
     *
     * Returns null when the submitted version is stale; callers turn that into
     * a friendly reload prompt instead of overwriting newer changes.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, string>  $tagNames
     */
    public function update(Household $household, int $menuItemId, array $data, array $tagNames = []): ?MenuItem
    {
        return DB::transaction(function () use ($household, $menuItemId, $data, $tagNames): ?MenuItem {
            $item = $household->menuItems()->lockForUpdate()->findOrFail($menuItemId);

            if ($item->version !== (int) $data['version']) {
                return null;
            }

            $item->fill([
                'name' => trim((string) $data['name']),
                'description' => $this->cleanDescription($data['description'] ?? null),
                'category' => $data['category'],
                'estimated_minutes' => $data['estimated_minutes'] ?? null,
                'is_favorite' => (bool) $data['is_favorite'],
            ]);

            $item->version = $item->version + 1;
            $item->save();

            $this->syncMealTypes($item, (array) $data['meal_types']);
            $this->syncTags($household, $item, $tagNames);

            return $item->refresh()->load(['mealTypeAssignments', 'tags']);
        });
    }

    public function setFavorite(Household $household, int $menuItemId, bool $favorite, int $version): ?MenuItem
    {
        return DB::transaction(function () use ($household, $menuItemId, $favorite, $version): ?MenuItem {
            $item = $household->menuItems()->lockForUpdate()->findOrFail($menuItemId);

            if ($item->version !== $version) {
                return null;
            }

            if ($item->is_favorite !== $favorite) {
                $item->forceFill([
                    'is_favorite' => $favorite,
                    'version' => $item->version + 1,
                ])->save();
            }

            return $item->refresh();
        });
    }

    public function setArchived(Household $household, int $menuItemId, bool $archived, int $version): ?MenuItem
    {
        return DB::transaction(function () use ($household, $menuItemId, $archived, $version): ?MenuItem {
            $item = $household->menuItems()->lockForUpdate()->findOrFail($menuItemId);

            if ($item->version !== $version) {
                return null;
            }

            if ($item->isArchived() !== $archived) {
                $item->forceFill([
                    'archived_at' => $archived ? now() : null,
                    'version' => $item->version + 1,
                ])->save();
            }

            return $item->refresh();
        });
    }

    /**
     * Import selected starter ideas as ordinary household-owned menu items.
     *
     * Repeated submissions are safe: ideas already on the Menu (matched on a
     * case-insensitive name) are skipped rather than duplicated.
     *
     * @param  array<int, string>  $starterIds
     * @return array{imported: int, skipped: int}
     */
    public function importStarters(Household $household, User $user, array $starterIds): array
    {
        $selected = array_values(array_unique(
            array_intersect($starterIds, $this->starters->ids()),
        ));

        $result = ['imported' => 0, 'skipped' => 0];

        DB::transaction(function () use ($household, $user, $selected, &$result): void {
            $existing = $household->menuItems()
                ->pluck('name')
                ->mapWithKeys(fn (string $name): array => [
                    MenuItem::normalizeName($name) => true,
                ])
                ->all();

            foreach ($selected as $id) {
                $definition = $this->starters->find($id);

                if ($definition === null) {
                    continue;
                }

                $normalized = MenuItem::normalizeName((string) $definition['name']);

                if (isset($existing[$normalized])) {
                    $result['skipped']++;

                    continue;
                }

                $this->create($household, $user, [
                    'name' => $definition['name'],
                    'description' => $definition['description'] ?? null,
                    'category' => $definition['category'],
                    'meal_types' => $definition['meal_types'],
                    'estimated_minutes' => $definition['estimated_minutes'] ?? null,
                    'is_favorite' => false,
                ], (array) ($definition['tags'] ?? []));

                $existing[$normalized] = true;
                $result['imported']++;
            }
        });

        return $result;
    }

    private function cleanDescription(mixed $description): ?string
    {
        if (! is_string($description)) {
            return null;
        }

        $description = trim($description);

        return $description === '' ? null : $description;
    }

    /**
     * @param  array<int, mixed>  $mealTypes
     */
    private function syncMealTypes(MenuItem $item, array $mealTypes): void
    {
        $values = collect($mealTypes)
            ->map(fn (mixed $value): string => (string) $value)
            ->filter(fn (string $value): bool => MealType::tryFrom($value) !== null)
            ->unique()
            ->values()
            ->all();

        if ($values === []) {
            $values = [MealType::Dinner->value];
        }

        $item->mealTypeAssignments()
            ->whereNotIn('meal_type', $values)
            ->delete();

        foreach ($values as $value) {
            $item->mealTypeAssignments()->firstOrCreate(['meal_type' => $value]);
        }
    }

    /**
     * @param  array<int, string>  $tagNames
     */
    private function syncTags(Household $household, MenuItem $item, array $tagNames): void
    {
        $tagIds = [];

        foreach ($tagNames as $name) {
            $normalized = Tag::normalize((string) $name);

            if ($normalized === '') {
                continue;
            }

            $tag = $household->tags()->firstOrCreate(
                ['normalized_name' => $normalized],
                ['name' => trim((string) $name)],
            );

            $tagIds[] = $tag->getKey();
        }

        $item->tags()->sync(array_values(array_unique($tagIds)));
    }
}
