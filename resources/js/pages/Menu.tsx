import type { FormEvent } from 'react';
import { useEffect, useState } from 'react';
import { LinkButton, Button } from '@/components/ui/Button';
import { useForm, usePage, router } from '@inertiajs/react';
import {
    BookOpen,
    ChevronLeft,
    ChevronRight,
    ListFilter,
    Plus,
    Search,
    Sparkles,
} from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { PageHeader } from '@/components/PageHeader';
import { EmptyState } from '@/components/EmptyState';
import { Alert } from '@/components/ui/Alert';
import { Card } from '@/components/ui/Card';
import { Field, Select, TextInput } from '@/components/ui/Field';
import { MenuItemCard } from '@/components/menu/MenuItemCard';
import { MenuItemFormDialog } from '@/components/menu/MenuItemFormDialog';
import type {
    ArchivedFilter,
    MealTypeValue,
    MenuCategoryValue,
    MenuFilters,
    MenuItemSummary,
    MenuSort,
    MenuTag,
    Option,
    Paginated,
    SharedProps,
} from '@/types';

interface MenuProps {
    items: Paginated<MenuItemSummary>;
    filters: MenuFilters;
    categoryOptions: Option[];
    mealTypeOptions: Option[];
    tagOptions: MenuTag[];
    enabledMealTypes: MealTypeValue[];
    counts: {
        all: number;
        active: number;
        archived: number;
    };
}

type NavigationFilters = Partial<MenuFilters> & { page?: number };

export default function Menu({
    items,
    filters,
    categoryOptions,
    mealTypeOptions,
    tagOptions,
    counts,
}: MenuProps) {
    const { errors } = usePage<SharedProps>().props;
    const quickForm = useForm<{ name: string; duplicate?: string }>({
        name: '',
    });
    const [search, setSearch] = useState(filters.q);
    const [editorItem, setEditorItem] = useState<
        MenuItemSummary | null | undefined
    >(undefined);

    useEffect(() => {
        setSearch(filters.q);
    }, [filters.q]);

    function navigate(next: NavigationFilters) {
        const merged = { ...filters, ...next };
        const query: Record<string, string> = {};

        if (merged.q) {
            query.q = merged.q;
        }

        if (merged.category) {
            query.category = merged.category;
        }

        if (merged.meal_type) {
            query.meal_type = merged.meal_type;
        }

        if (merged.tag) {
            query.tag = String(merged.tag);
        }

        if (merged.favorites) {
            query.favorites = '1';
        }

        if (merged.archived !== 'active') {
            query.archived = merged.archived;
        }

        if (merged.sort !== 'name') {
            query.sort = merged.sort;
        }

        if (next.page && next.page > 1) {
            query.page = String(next.page);
        }

        router.get('/menu', query, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    }

    function submitSearch(event: FormEvent) {
        event.preventDefault();
        navigate({ q: search.trim() });
    }

    function submitQuickAdd(event: FormEvent) {
        event.preventDefault();

        if (!quickForm.data.name.trim()) {
            return;
        }

        quickForm.transform((data) => ({ ...data, name: data.name.trim() }));
        quickForm.post('/menu', {
            preserveScroll: true,
            onSuccess: () => {
                quickForm.reset();
                quickForm.clearErrors();
            },
            onFinish: () => quickForm.transform((data) => data),
        });
    }

    function addDuplicateAnyway() {
        router.post(
            '/menu',
            { name: quickForm.data.name.trim(), allow_duplicate: true },
            {
                preserveScroll: true,
                onSuccess: () => {
                    quickForm.reset();
                    quickForm.clearErrors();
                },
            },
        );
    }

    function focusQuickAdd() {
        document.getElementById('quick-add-name')?.focus();
    }

    return (
        <AppLayout title="Menu">
            <PageHeader
                eyebrow="The Menu"
                title="Your household's ideas"
                description="Meals worth remembering, without the recipe homework."
                actions={
                    <LinkButton
                        href="/menu/starters"
                        variant="secondary"
                        aria-label="Browse starter ideas"
                    >
                        <Sparkles aria-hidden="true" className="size-4" />
                        Starter ideas
                    </LinkButton>
                }
            />

            {errors.version && (
                <Alert tone="error" title="Reload needed" className="mt-5">
                    <p>{errors.version}</p>
                    <Button
                        variant="secondary"
                        size="sm"
                        className="mt-2"
                        onClick={() => router.reload()}
                    >
                        Reload
                    </Button>
                </Alert>
            )}

            <Card className="mt-6">
                <form
                    onSubmit={submitQuickAdd}
                    className="flex flex-col gap-3 sm:flex-row sm:items-end"
                    noValidate
                >
                    <Field
                        id="quick-add-name"
                        label="Quick add"
                        error={quickForm.errors.name}
                        hint="Just a name. Dinner and main are assumed; details can wait."
                        className="flex-1"
                        required
                    >
                        <TextInput
                            id="quick-add-name"
                            name="name"
                            autoComplete="off"
                            placeholder="Tacos, lasagna, leftover night…"
                            value={quickForm.data.name}
                            error={quickForm.errors.name}
                            onChange={(event) =>
                                quickForm.setData('name', event.target.value)
                            }
                        />
                    </Field>
                    <Button
                        type="submit"
                        disabled={quickForm.processing || !quickForm.data.name.trim()}
                        className="sm:mb-6"
                    >
                        <Plus aria-hidden="true" className="size-4" />
                        {quickForm.processing ? 'Adding…' : 'Add idea'}
                    </Button>
                </form>

                {quickForm.errors.duplicate && (
                    <Alert tone="warning" title="Looks familiar">
                        <p>{quickForm.errors.duplicate}</p>
                        <Button
                            variant="secondary"
                            size="sm"
                            className="mt-2"
                            onClick={addDuplicateAnyway}
                        >
                            Add it anyway
                        </Button>
                    </Alert>
                )}

                <Button
                    variant="tertiary"
                    size="sm"
                    className="mt-3"
                    onClick={() => setEditorItem(null)}
                >
                    Add with details
                </Button>
            </Card>

            <Card className="mt-5">
                <div className="mb-4 flex items-center gap-2">
                    <ListFilter aria-hidden="true" className="size-4 text-muted" />
                    <h2 className="text-lg text-ink">Find something</h2>
                </div>

                <form onSubmit={submitSearch} className="space-y-4" noValidate>
                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <Field id="menu-search" label="Search">
                            <div className="flex gap-2">
                                <TextInput
                                    id="menu-search"
                                    type="search"
                                    autoComplete="off"
                                    placeholder="Name or description"
                                    value={search}
                                    onChange={(event) =>
                                        setSearch(event.target.value)
                                    }
                                    className="min-w-0 flex-1"
                                />
                                <Button
                                    type="submit"
                                    variant="secondary"
                                    aria-label="Search the Menu"
                                >
                                    <Search
                                        aria-hidden="true"
                                        className="size-4"
                                    />
                                </Button>
                            </div>
                        </Field>

                        <Field id="menu-category" label="Category">
                            <Select
                                id="menu-category"
                                value={filters.category ?? ''}
                                onChange={(event) =>
                                    navigate({
                                        category: event.target.value
                                            ? (event.target
                                                  .value as MenuCategoryValue)
                                            : null,
                                    })
                                }
                            >
                                <option value="">All categories</option>
                                {categoryOptions.map((option) => (
                                    <option
                                        key={option.value}
                                        value={option.value}
                                    >
                                        {option.label}
                                    </option>
                                ))}
                            </Select>
                        </Field>

                        <Field id="menu-meal-type" label="Meal type">
                            <Select
                                id="menu-meal-type"
                                value={filters.meal_type ?? ''}
                                onChange={(event) =>
                                    navigate({
                                        meal_type: event.target.value
                                            ? (event.target
                                                  .value as MealTypeValue)
                                            : null,
                                    })
                                }
                            >
                                <option value="">All meal types</option>
                                {mealTypeOptions.map((option) => (
                                    <option
                                        key={option.value}
                                        value={option.value}
                                    >
                                        {option.label}
                                    </option>
                                ))}
                            </Select>
                        </Field>

                        <Field id="menu-tag" label="Tag">
                            <Select
                                id="menu-tag"
                                value={filters.tag ? String(filters.tag) : ''}
                                onChange={(event) =>
                                    navigate({
                                        tag: event.target.value
                                            ? Number(event.target.value)
                                            : null,
                                    })
                                }
                            >
                                <option value="">All tags</option>
                                {tagOptions.map((tag) => (
                                    <option key={tag.id} value={tag.id}>
                                        {tag.name}
                                    </option>
                                ))}
                            </Select>
                        </Field>

                        <Field id="menu-archived" label="Archived">
                            <Select
                                id="menu-archived"
                                value={filters.archived}
                                onChange={(event) =>
                                    navigate({
                                        archived: event.target
                                            .value as ArchivedFilter,
                                    })
                                }
                            >
                                <option value="active">Active ideas</option>
                                <option value="all">Include archived</option>
                                <option value="only">Archived only</option>
                            </Select>
                        </Field>

                        <Field id="menu-sort" label="Sort">
                            <Select
                                id="menu-sort"
                                value={filters.sort}
                                onChange={(event) =>
                                    navigate({
                                        sort: event.target.value as MenuSort,
                                    })
                                }
                            >
                                <option value="name">Name (A–Z)</option>
                                <option value="last_eaten">
                                    Last eaten (newest first)
                                </option>
                            </Select>
                            {filters.sort === 'last_eaten' && (
                                <p className="text-sm text-muted">
                                    No meals logged yet, so this shows name
                                    order for now.
                                </p>
                            )}
                        </Field>
                    </div>

                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <label className="flex min-h-11 items-center gap-2 text-sm text-ink">
                            <input
                                type="checkbox"
                                checked={filters.favorites}
                                onChange={(event) =>
                                    navigate({
                                        favorites: event.target.checked,
                                    })
                                }
                                className="size-4 rounded border-control text-primary accent-primary focus:ring-primary"
                            />
                            Favorites only
                        </label>

                        {filters.has_active && (
                            <Button
                                variant="tertiary"
                                size="sm"
                                onClick={() => router.get('/menu')}
                            >
                                Clear filters
                            </Button>
                        )}
                    </div>
                </form>
            </Card>

            <div className="mt-6 flex flex-wrap items-center justify-between gap-3">
                <p className="text-sm text-muted">
                    {items.total === 0
                        ? 'No ideas to show'
                        : `Showing ${items.from}–${items.to} of ${items.total} ${
                              items.total === 1 ? 'idea' : 'ideas'
                          }`}
                    {filters.has_active && ' matching your filters'}
                </p>
                <p className="text-sm text-muted">
                    {counts.active} active
                    {counts.archived > 0 && ` · ${counts.archived} archived`}
                </p>
            </div>

            {items.data.length > 0 ? (
                <div className="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    {items.data.map((item) => (
                        <MenuItemCard
                            key={item.id}
                            item={item}
                            mealTypeOptions={mealTypeOptions}
                            onEdit={() => setEditorItem(item)}
                        />
                    ))}
                </div>
            ) : counts.all === 0 ? (
                <EmptyState
                    icon={BookOpen}
                    title="Apparently, we eat nothing."
                    description="Start with something you already know how to make. A name is the whole requirement."
                    action={<Button onClick={focusQuickAdd}>Add your first idea</Button>}
                    className="mt-4"
                />
            ) : (
                <EmptyState
                    icon={Search}
                    title="Nothing matches. Suspicious."
                    description="Try a different search, a wider category, or fewer filters."
                    action={
                        <LinkButton href="/menu" variant="secondary">
                            Clear filters
                        </LinkButton>
                    }
                    className="mt-4"
                />
            )}

            {items.last_page > 1 && (
                <nav
                    aria-label="Menu pages"
                    className="mt-6 flex items-center justify-between gap-3"
                >
                    <Button
                        variant="secondary"
                        size="sm"
                        disabled={items.current_page <= 1}
                        onClick={() => navigate({ page: items.current_page - 1 })}
                    >
                        <ChevronLeft aria-hidden="true" className="size-4" />
                        Previous
                    </Button>
                    <span className="text-sm text-muted">
                        Page {items.current_page} of {items.last_page}
                    </span>
                    <Button
                        variant="secondary"
                        size="sm"
                        disabled={items.current_page >= items.last_page}
                        onClick={() => navigate({ page: items.current_page + 1 })}
                    >
                        Next
                        <ChevronRight aria-hidden="true" className="size-4" />
                    </Button>
                </nav>
            )}

            {editorItem !== undefined && (
                <MenuItemFormDialog
                    key={editorItem?.id ?? 'new'}
                    item={editorItem}
                    categoryOptions={categoryOptions}
                    mealTypeOptions={mealTypeOptions}
                    onClose={() => setEditorItem(undefined)}
                />
            )}
        </AppLayout>
    );
}
