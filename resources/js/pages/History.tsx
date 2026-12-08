import { useState } from 'react';
import type { FormEvent } from 'react';
import { usePage, router } from '@inertiajs/react';
import { History as HistoryIcon, Plus } from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { PageHeader } from '@/components/PageHeader';
import { Alert } from '@/components/ui/Alert';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardDescription, CardTitle } from '@/components/ui/Card';
import { EmptyState } from '@/components/EmptyState';
import { Field, TextInput } from '@/components/ui/Field';
import { mealTypeLabel } from '@/lib/menu';
import { formatDay, shiftDays } from '@/lib/dates';
import type {
    HistoryProps,
    MealPlanStatusValue,
    MealPlanSummary,
    SharedProps,
} from '@/types';

const statusCopy: Record<MealPlanStatusValue, string> = {
    planned: 'Planned',
    eaten: 'Eaten',
    skipped: 'Skipped',
};

const statusTones: Record<MealPlanStatusValue, 'neutral' | 'sage' | 'mustard'> = {
    planned: 'neutral',
    eaten: 'sage',
    skipped: 'mustard',
};

export default function History({
    meals,
    filters,
    mealTypeOptions,
    lastEaten,
    counts,
}: HistoryProps) {
    const { errors } = usePage<SharedProps>().props;
    const [search, setSearch] = useState(filters.q);
    function submitSearch(event: FormEvent) {
        event.preventDefault();

        const query: Record<string, string> = {};

        if (search.trim()) {
            query.q = search.trim();
        }

        router.get('/history', query, {
            preserveScroll: true,
            preserveState: true,
            replace: true,
        });
    }

    function haveItAgain(plan: MealPlanSummary) {
        router.post('/history/have-it-again', {
            source_meal_plan_id: plan.id,
            meal_date: shiftDays(plan.meal_date, 7),
            meal_type: plan.meal_type,
            replace: false,
        }, { preserveScroll: true });
    }

    return (
        <AppLayout title="History">
            <PageHeader
                eyebrow="The Archive"
                title="History"
                description="What you actually ate, as opposed to what you meant to."
                actions={
                    <Button size="sm" onClick={() => router.get('/planner')}>
                        <Plus aria-hidden="true" className="size-4" />
                        Plan next
                    </Button>
                }
            />

            {errors.meal_plan ? (
                <Alert tone="error" title="Not this time" className="mt-5">
                    <p>{errors.meal_plan}</p>
                </Alert>
            ) : null}

            {lastEaten ? (
                <Card className="mt-5">
                    <div className="flex items-start justify-between gap-3">
                        <div>
                            <CardTitle className="text-lg">Last eaten</CardTitle>
                            <CardDescription>
                                {formatDay(lastEaten.meal_date)} ·{' '}
                                {mealTypeLabel(mealTypeOptions, lastEaten.meal_type)}
                            </CardDescription>
                        </div>
                        <Badge tone={statusTones[lastEaten.status]}>
                            {statusCopy[lastEaten.status]}
                        </Badge>
                    </div>

                    <p className="mt-3 text-sm font-medium text-ink">
                        {lastEaten.dishes.map((dish) => dish.name).join(', ')}
                    </p>

                    <div className="mt-4">
                        <Button size="sm" onClick={() => haveItAgain(lastEaten)}>
                            <Plus aria-hidden="true" className="size-4" />
                            Have it again
                        </Button>
                    </div>
                </Card>
            ) : null}

            <Card className="mt-5">
                <h2 className="text-lg text-ink">Meals worth remembering</h2>
                <p className="mt-1 text-sm text-muted">
                    The honest record. Dinner, dammit, we did eat this.
                </p>

                <form onSubmit={submitSearch} className="mt-4">
                    <div className="flex flex-col gap-2 sm:flex-row">
                        <Field id="history-search" label="Search" className="flex-1">
                            <TextInput
                                id="history-search"
                                type="search"
                                value={search}
                                onChange={(event) => setSearch(event.target.value)}
                            />
                        </Field>
                        <Button type="submit" variant="secondary">
                            Search
                        </Button>
                        {filters.has_active ? (
                            <Button
                                type="button"
                                variant="tertiary"
                                onClick={() =>
                                    router.get('/history', {}, {
                                        preserveScroll: true,
                                        preserveState: true,
                                        replace: true,
                                    })
                                }
                            >
                                Clear
                            </Button>
                        ) : null}
                    </div>
                </form>

                <div className="mt-5">
                    {meals.data.length > 0 ? (
                        <ol className="space-y-3">
                            {meals.data.map((plan) => (
                                <li
                                    key={plan.id}
                                    className="rounded-xl border border-linen bg-background p-3"
                                >
                                    <div className="flex flex-wrap items-center gap-1.5">
                                        <Badge tone={statusTones[plan.status]}>
                                            {statusCopy[plan.status]}
                                        </Badge>
                                        <Badge tone="neutral">
                                            {mealTypeLabel(mealTypeOptions, plan.meal_type)}
                                        </Badge>
                                    </div>

                                    <h3 className="mt-2 text-lg text-ink">
                                        {formatDay(plan.meal_date)}
                                    </h3>

                                    <p className="mt-1 text-sm font-medium text-ink">
                                        {plan.dishes.map((dish) => dish.name).join(', ')}
                                    </p>

                                    {plan.notes ? (
                                        <p className="mt-1 text-xs text-muted">
                                            {plan.notes}
                                        </p>
                                    ) : null}

                                    {plan.status === 'eaten' ? (
                                        <div className="mt-3">
                                            <Button
                                                size="sm"
                                                variant="secondary"
                                                onClick={() => haveItAgain(plan)}
                                            >
                                                <Plus aria-hidden="true" className="size-4" />
                                                Have it again
                                            </Button>
                                        </div>
                                    ) : null}
                                </li>
                            ))}
                        </ol>
                    ) : (
                        <EmptyState
                            icon={HistoryIcon}
                            title="No meals eaten yet."
                            description="Once meals are marked eaten, they'll show up here with a simple way to have them again."
                            action={
                                <Button onClick={() => router.get('/planner')}>
                                    Plan a meal
                                </Button>
                            }
                        />
                    )}
                </div>

                <div className="mt-5 flex flex-wrap items-center justify-between gap-3">
                    <p className="text-sm text-muted">
                        {meals.total} {meals.total === 1 ? 'meal' : 'meals'} eaten
                        {filters.has_active ? ' matching your search' : ''}
                    </p>
                    {meals.last_page > 1 ? (
                        <div className="flex items-center gap-2">
                            <Button
                                variant="secondary"
                                size="sm"
                                disabled={meals.current_page <= 1}
                                onClick={() =>
                                    router.get('/history', { page: meals.current_page - 1 })
                                }
                            >
                                Previous
                            </Button>
                            <span className="text-sm text-muted">
                                Page {meals.current_page} of {meals.last_page}
                            </span>
                            <Button
                                variant="secondary"
                                size="sm"
                                disabled={meals.current_page >= meals.last_page}
                                onClick={() =>
                                    router.get('/history', {
                                        page: meals.current_page + 1,
                                    })
                                }
                            >
                                Next
                            </Button>
                        </div>
                    ) : null}
                </div>
            </Card>
        </AppLayout>
    );
}
