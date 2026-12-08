<?php

namespace App\Http\Controllers;

use App\Enums\MealType;
use App\Enums\MenuItemCategory;
use App\Http\Requests\ArchiveMenuItemRequest;
use App\Http\Requests\FavoriteMenuItemRequest;
use App\Http\Requests\StoreMenuItemRequest;
use App\Http\Requests\UpdateMenuItemRequest;
use App\Models\Household;
use App\Models\MenuItem;
use App\Models\Tag;
use App\Services\MenuItemService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class MenuController extends Controller
{
    public function index(Request $request): Response
    {
        $household = $this->household($request);
        $filters = $this->filters($request);

        $query = $household->menuItems()->with(['tags', 'mealTypeAssignments']);

        match ($filters['archived']) {
            'only' => $query->archived(),
            'all' => null,
            default => $query->active(),
        };

        if ($filters['q'] !== '') {
            $term = '%'.addcslashes($filters['q'], '%_\\').'%';

            $query->where(function ($query) use ($term): void {
                $query->where('name', 'like', $term)
                    ->orWhere('description', 'like', $term);
            });
        }

        if ($filters['category'] !== null) {
            $query->where('category', $filters['category']);
        }

        if ($filters['meal_type'] !== null) {
            $query->whereHas('mealTypeAssignments', function ($query) use ($filters): void {
                $query->where('meal_type', $filters['meal_type']);
            });
        }

        if ($filters['tag'] !== null) {
            $query->whereHas('tags', function ($query) use ($filters): void {
                $query->whereKey($filters['tag']);
            });
        }

        if ($filters['favorites']) {
            $query->where('is_favorite', true);
        }

        // "Last eaten" ordering joins meal history in Phase 3. Until meal plans
        // exist every idea is never eaten, so name is the honest tie-break.
        $query->orderBy('name')->orderBy('id');

        $items = $query
            ->paginate(24)
            ->withQueryString()
            ->through(fn (MenuItem $item): array => $this->present($item));

        return Inertia::render('Menu', [
            'items' => $items,
            'filters' => [
                ...$filters,
                'has_active' => $this->hasActiveFilters($filters),
            ],
            'categoryOptions' => MenuItemCategory::options(),
            'mealTypeOptions' => MealType::options(),
            'tagOptions' => $household->tags()
                ->whereHas('menuItems')
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (Tag $tag): array => [
                    'id' => $tag->getKey(),
                    'name' => $tag->name,
                ])
                ->values()
                ->all(),
            'enabledMealTypes' => $household->enabledMealTypeValues(),
            'counts' => [
                'all' => $household->menuItems()->count(),
                'active' => $household->menuItems()->active()->count(),
                'archived' => $household->menuItems()->archived()->count(),
            ],
        ]);
    }

    public function store(StoreMenuItemRequest $request, MenuItemService $menu): RedirectResponse
    {
        $household = $this->household($request);

        Gate::authorize('create', [MenuItem::class, $household]);

        $item = $menu->create(
            $household,
            $request->user(),
            $request->validated(),
            $request->tagNames(),
        );

        return back()->with('success', "“{$item->name}” is on the Menu.");
    }

    public function update(UpdateMenuItemRequest $request, int $menuItem, MenuItemService $menu): RedirectResponse
    {
        $household = $this->household($request);
        $item = $household->menuItems()->findOrFail($menuItem);

        Gate::authorize('update', $item);

        $updated = $menu->update(
            $household,
            $item->getKey(),
            $request->validated(),
            $request->tagNames(),
        );

        if ($updated === null) {
            return $this->staleResponse();
        }

        return back()->with('success', "Saved changes to “{$updated->name}”.");
    }

    public function favorite(FavoriteMenuItemRequest $request, int $menuItem, MenuItemService $menu): RedirectResponse
    {
        $household = $this->household($request);
        $item = $household->menuItems()->findOrFail($menuItem);

        Gate::authorize('update', $item);

        $updated = $menu->setFavorite(
            $household,
            $item->getKey(),
            $request->boolean('favorite'),
            (int) $request->validated('version'),
        );

        if ($updated === null) {
            return $this->staleResponse();
        }

        return back()->with(
            'success',
            $updated->is_favorite ? 'That’s a keeper.' : 'Removed from favorites.',
        );
    }

    public function archive(ArchiveMenuItemRequest $request, int $menuItem, MenuItemService $menu): RedirectResponse
    {
        $household = $this->household($request);
        $item = $household->menuItems()->findOrFail($menuItem);

        Gate::authorize('archive', $item);

        $archived = $request->boolean('archived');

        $updated = $menu->setArchived(
            $household,
            $item->getKey(),
            $archived,
            (int) $request->validated('version'),
        );

        if ($updated === null) {
            return $this->staleResponse();
        }

        return back()->with(
            'success',
            $archived
                ? "“{$updated->name}” is archived. Past meals keep their history."
                : "“{$updated->name}” is back on the Menu.",
        );
    }

    private function household(Request $request): Household
    {
        $household = $request->attributes->get('household');

        abort_unless($household instanceof Household, 500);

        return $household;
    }

    /**
     * @return array{q: string, category: ?string, meal_type: ?string, tag: ?int, favorites: bool, archived: string, sort: string}
     */
    private function filters(Request $request): array
    {
        $archived = (string) $request->query('archived', 'active');

        return [
            'q' => mb_substr(trim((string) $request->query('q', '')), 0, 100),
            'category' => MenuItemCategory::tryFrom((string) $request->query('category', ''))?->value,
            'meal_type' => MealType::tryFrom((string) $request->query('meal_type', ''))?->value,
            'tag' => filter_var($request->query('tag'), FILTER_VALIDATE_INT) ?: null,
            'favorites' => $request->boolean('favorites'),
            'archived' => in_array($archived, ['all', 'only'], true) ? $archived : 'active',
            'sort' => $request->query('sort') === 'last_eaten' ? 'last_eaten' : 'name',
        ];
    }

    /**
     * @param  array{q: string, category: ?string, meal_type: ?string, tag: ?int, favorites: bool, archived: string, sort: string}  $filters
     */
    private function hasActiveFilters(array $filters): bool
    {
        return $filters['q'] !== ''
            || $filters['category'] !== null
            || $filters['meal_type'] !== null
            || $filters['tag'] !== null
            || $filters['favorites']
            || $filters['archived'] !== 'active';
    }

    /**
     * @return array<string, mixed>
     */
    private function present(MenuItem $item): array
    {
        return [
            'id' => $item->getKey(),
            'name' => $item->name,
            'description' => $item->description,
            'category' => $item->category->value,
            'category_label' => $item->category->label(),
            'estimated_minutes' => $item->estimated_minutes,
            'is_favorite' => $item->is_favorite,
            'is_archived' => $item->isArchived(),
            'version' => $item->version,
            'meal_types' => $item->mealTypeValues(),
            'tags' => $item->tags
                ->map(fn (Tag $tag): array => [
                    'id' => $tag->getKey(),
                    'name' => $tag->name,
                ])
                ->values()
                ->all(),
            // History is derived from eaten meal plans in Phase 3.
            'last_eaten_at' => null,
        ];
    }

    private function staleResponse(): RedirectResponse
    {
        return back()
            ->withErrors([
                'version' => 'This idea changed in another tab. Reload and try again.',
            ])
            ->with('error', 'Nothing was overwritten. Reload to see the latest version.');
    }
}
