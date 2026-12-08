import type { FormEvent } from 'react';
import { useState } from 'react';
import { useForm } from '@inertiajs/react';
import { Check, Sparkles, UtensilsCrossed } from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { PageHeader } from '@/components/PageHeader';
import { Alert } from '@/components/ui/Alert';
import { Badge } from '@/components/ui/Badge';
import { Button, LinkButton } from '@/components/ui/Button';
import { Card, CardDescription, CardTitle } from '@/components/ui/Card';
import { mealTypeLabel } from '@/lib/menu';
import type { MealTypeValue, MenuCategoryValue, Option } from '@/types';

interface StarterItem {
    id: string;
    name: string;
    category: MenuCategoryValue;
    meal_types: MealTypeValue[];
    estimated_minutes: number | null;
    description: string | null;
    tags: string[];
    already_on_menu: boolean;
}

interface StarterGroup {
    id: string;
    label: string;
    description: string;
    items: StarterItem[];
}

export default function Starters({
    groups,
    existingCount,
    categoryOptions,
    mealTypeOptions,
}: {
    groups: StarterGroup[];
    existingCount: number;
    categoryOptions: Option[];
    mealTypeOptions: Option[];
}) {
    const [selected, setSelected] = useState<string[]>([]);
    const form = useForm<{ items: string[] }>({ items: [] });

    function categoryLabel(category: MenuCategoryValue): string {
        return (
            categoryOptions.find((option) => option.value === category)?.label ??
            category
        );
    }

    function toggleItem(id: string) {
        setSelected((current) =>
            current.includes(id)
                ? current.filter((value) => value !== id)
                : [...current, id],
        );
    }

    function toggleGroup(group: StarterGroup) {
        const available = group.items
            .filter((item) => !item.already_on_menu)
            .map((item) => item.id);

        const allSelected = available.every((id) => selected.includes(id));

        setSelected((current) =>
            allSelected
                ? current.filter((id) => !available.includes(id))
                : Array.from(new Set([...current, ...available])),
        );
    }

    function submit(event: FormEvent) {
        event.preventDefault();
        form.transform((data) => ({ ...data, items: selected }));
        form.post('/menu/starters');
    }

    return (
        <AppLayout title="Starter ideas">
            <PageHeader
                eyebrow="The Menu"
                title="Steal a few good ideas"
                description="A small library of meals people actually make. Pick what sounds edible; everything becomes an ordinary, editable Menu idea."
                actions={
                    <LinkButton href="/menu" variant="secondary">
                        Skip for now
                    </LinkButton>
                }
            />

            <Alert tone="warning" title="Suggestions, not dietary advice" className="mt-5">
                <p>
                    Names and tags can't promise allergen safety or suit every
                    household. Check what's in it before you cook it.
                </p>
            </Alert>

            <Card className="mt-5">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <CardTitle>
                            {selected.length === 0
                                ? 'Nothing selected yet'
                                : `${selected.length} ${
                                      selected.length === 1 ? 'idea' : 'ideas'
                                  } selected`}
                        </CardTitle>
                        <CardDescription>
                            {existingCount > 0
                                ? `Your Menu already has ${existingCount} ${
                                      existingCount === 1 ? 'idea' : 'ideas'
                                  }. Matching names are skipped, not duplicated.`
                                : 'Imported ideas are yours to rename, tag, archive or ignore.'}
                        </CardDescription>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <LinkButton href="/menu" variant="tertiary">
                            Skip
                        </LinkButton>
                        <Button
                            type="submit"
                            form="starter-import-form"
                            disabled={selected.length === 0 || form.processing}
                        >
                            <Sparkles aria-hidden="true" className="size-4" />
                            {form.processing
                                ? 'Importing…'
                                : `Import ${selected.length || ''} ${
                                      selected.length === 1 ? 'idea' : 'ideas'
                                  }`.trim()}
                        </Button>
                    </div>
                </div>

                {form.errors.items && (
                    <Alert tone="error" className="mt-4">
                        {form.errors.items}
                    </Alert>
                )}
            </Card>

            <form id="starter-import-form" onSubmit={submit} className="mt-5 space-y-5">
                {groups.map((group) => {
                    const available = group.items.filter(
                        (item) => !item.already_on_menu,
                    );
                    const allSelected =
                        available.length > 0 &&
                        available.every((item) => selected.includes(item.id));

                    return (
                        <Card key={group.id} as="section">
                            <div className="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <CardTitle>{group.label}</CardTitle>
                                    <CardDescription>
                                        {group.description}
                                    </CardDescription>
                                </div>
                                {available.length > 0 && (
                                    <Button
                                        variant="tertiary"
                                        size="sm"
                                        onClick={() => toggleGroup(group)}
                                    >
                                        {allSelected
                                            ? `Clear ${group.label.toLowerCase()}`
                                            : `Select all ${available.length}`}
                                    </Button>
                                )}
                            </div>

                            <ul className="mt-4 grid gap-2 sm:grid-cols-2">
                                {group.items.map((item) => {
                                    const checked = selected.includes(item.id);

                                    return (
                                        <li
                                            key={item.id}
                                            className={`rounded-xl border p-3 ${
                                                item.already_on_menu
                                                    ? 'border-linen bg-linen/25'
                                                    : checked
                                                      ? 'border-primary/40 bg-primary/5'
                                                      : 'border-linen bg-surface'
                                            }`}
                                        >
                                            <label className="flex cursor-pointer items-start gap-3">
                                                <input
                                                    type="checkbox"
                                                    className="mt-1 size-4 shrink-0 rounded border-control text-primary accent-primary focus:ring-primary"
                                                    checked={checked}
                                                    disabled={item.already_on_menu}
                                                    onChange={() => toggleItem(item.id)}
                                                />
                                                <span className="min-w-0 flex-1">
                                                    <span className="flex flex-wrap items-center gap-1.5">
                                                        <span className="text-sm font-medium text-ink">
                                                            {item.name}
                                                        </span>
                                                        {item.already_on_menu && (
                                                            <Badge tone="sage">
                                                                <Check
                                                                    aria-hidden="true"
                                                                    className="size-3"
                                                                />
                                                                Already on Menu
                                                            </Badge>
                                                        )}
                                                    </span>
                                                    <span className="mt-1 flex flex-wrap items-center gap-1.5">
                                                        <Badge>
                                                            {categoryLabel(
                                                                item.category,
                                                            )}
                                                        </Badge>
                                                        {item.meal_types.map(
                                                            (mealType) => (
                                                                <Badge
                                                                    key={mealType}
                                                                    tone="sage"
                                                                >
                                                                    {mealTypeLabel(
                                                                        mealTypeOptions,
                                                                        mealType,
                                                                    )}
                                                                </Badge>
                                                            ),
                                                        )}
                                                        {item.estimated_minutes && (
                                                            <span className="text-xs text-muted">
                                                                {
                                                                    item.estimated_minutes
                                                                }{' '}
                                                                min
                                                            </span>
                                                        )}
                                                    </span>
                                                    {item.description && (
                                                        <span className="mt-1.5 block text-xs leading-relaxed text-muted">
                                                            {item.description}
                                                        </span>
                                                    )}
                                                </span>
                                            </label>
                                        </li>
                                    );
                                })}
                            </ul>
                        </Card>
                    );
                })}
            </form>

            <div className="mt-6 flex items-start gap-3 rounded-xl border border-linen bg-linen/35 p-4 text-sm leading-relaxed text-muted">
                <UtensilsCrossed
                    aria-hidden="true"
                    className="mt-0.5 size-4 shrink-0"
                />
                <p>
                    Nothing here is required. The Menu works perfectly well with
                    one idea you typed yourself.
                </p>
            </div>
        </AppLayout>
    );
}
