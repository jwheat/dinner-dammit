<?php

namespace App\Support;

use App\Enums\MealType;
use App\Enums\MenuItemCategory;
use App\Models\MenuItem;
use LogicException;

/**
 * Loads the curated starter library from resources/data/starter-menu.json.
 *
 * The library is static content, not a database table. Imported ideas become
 * ordinary household-owned menu items.
 */
class StarterMenu
{
    /**
     * @var array<int, array{id: string, label: string, description: string, items: array<int, array<string, mixed>>}>|null
     */
    private ?array $groups = null;

    /**
     * @return array<int, array{id: string, label: string, description: string, items: array<int, array<string, mixed>>}>
     */
    public function groups(): array
    {
        if ($this->groups !== null) {
            return $this->groups;
        }

        $path = resource_path('data/starter-menu.json');

        if (! is_file($path)) {
            throw new LogicException("Starter menu file is missing at {$path}.");
        }

        $decoded = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);

        $groups = $decoded['groups'] ?? null;

        if (! is_array($groups) || $groups === []) {
            throw new LogicException('Starter menu JSON must contain a non-empty groups array.');
        }

        $seenItemIds = [];
        $seenGroupIds = [];

        foreach ($groups as $group) {
            $groupId = $group['id'] ?? null;

            if (! is_string($groupId) || $groupId === '' || isset($seenGroupIds[$groupId])) {
                throw new LogicException('Starter menu groups need unique non-empty ids.');
            }

            $seenGroupIds[$groupId] = true;

            if (! is_array($group['items'] ?? null)) {
                throw new LogicException("Starter menu group [{$groupId}] has no items array.");
            }

            foreach ($group['items'] as $item) {
                $id = $item['id'] ?? null;

                if (! is_string($id) || $id === '' || isset($seenItemIds[$id])) {
                    throw new LogicException('Starter menu items need unique non-empty ids.');
                }

                $seenItemIds[$id] = true;

                $this->assertItemIsValid($id, $item);
            }
        }

        return $this->groups = $groups;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function items(): array
    {
        $items = [];

        foreach ($this->groups() as $group) {
            foreach ($group['items'] as $item) {
                $items[$item['id']] = $item + ['group' => $group['id']];
            }
        }

        return $items;
    }

    /**
     * @return array<int, string>
     */
    public function ids(): array
    {
        return array_keys($this->items());
    }

    public function find(string $id): ?array
    {
        return $this->items()[$id] ?? null;
    }

    /**
     * Groups annotated with whether the household already has a matching name.
     *
     * @param  array<int, string>  $householdItemNames
     * @return array<int, array<string, mixed>>
     */
    public function groupsFor(array $householdItemNames): array
    {
        $existing = array_flip(array_map(
            fn (string $name): string => MenuItem::normalizeName($name),
            $householdItemNames,
        ));

        return array_map(function (array $group) use ($existing): array {
            $group['items'] = array_map(function (array $item) use ($existing): array {
                $item['already_on_menu'] = isset($existing[MenuItem::normalizeName((string) $item['name'])]);

                return $item;
            }, $group['items']);

            return $group;
        }, $this->groups());
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function assertItemIsValid(string $id, array $item): void
    {
        $name = $item['name'] ?? null;

        if (! is_string($name) || trim($name) === '' || mb_strlen($name) > 160) {
            throw new LogicException("Starter item [{$id}] needs a name of 1-160 characters.");
        }

        if (! MenuItemCategory::tryFrom((string) ($item['category'] ?? '')) instanceof MenuItemCategory) {
            throw new LogicException("Starter item [{$id}] has an invalid category.");
        }

        $mealTypes = $item['meal_types'] ?? null;

        if (! is_array($mealTypes) || $mealTypes === []) {
            throw new LogicException("Starter item [{$id}] needs at least one meal type.");
        }

        foreach ($mealTypes as $mealType) {
            if (! MealType::tryFrom((string) $mealType) instanceof MealType) {
                throw new LogicException("Starter item [{$id}] has an invalid meal type.");
            }
        }

        $minutes = $item['estimated_minutes'] ?? null;

        if ($minutes !== null && (! is_int($minutes) || $minutes < 1 || $minutes > 600)) {
            throw new LogicException("Starter item [{$id}] has an invalid estimated time.");
        }

        if (isset($item['tags']) && ! is_array($item['tags'])) {
            throw new LogicException("Starter item [{$id}] tags must be an array.");
        }
    }
}
