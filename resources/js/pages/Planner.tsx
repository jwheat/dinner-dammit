import { useState } from 'react';
import type { FormEvent } from 'react';
import { usePage, router } from '@inertiajs/react';
import { ChevronLeft, ChevronRight, Plus } from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { PageHeader } from '@/components/PageHeader';
import { Alert } from '@/components/ui/Alert';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card } from '@/components/ui/Card';
import { Field, Select, Textarea, TextInput } from '@/components/ui/Field';
import { mealTypeLabel } from '@/lib/menu';
import { formatDay, shiftDays } from '@/lib/dates';
import type {
    CalendarDay,
    MealPlanKindValue,
    MealPlanStatusValue,
    MealPlanSummary,
    Option,
    PlannerProps,
    SharedProps,
} from '@/types';

const kindOptions: Option[] = [
    { value: 'home', label: 'Home meal' },
    { value: 'leftovers', label: 'Leftovers' },
    { value: 'eating_out', label: 'Eating out' },
    { value: 'no_meal', label: 'No meal' },
];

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

const kindCopy: Record<MealPlanKindValue, string> = {
    home: 'Home meal',
    leftovers: 'Leftovers',
    eating_out: 'Eating out',
    no_meal: 'No meal',
};

function DayCard({
    day,
    onMarkEaten,
    onSkip,
    onCancel,
    onHaveItAgain,
}: {
    day: CalendarDay;
    onMarkEaten: (plan: MealPlanSummary) => void;
    onSkip: (plan: MealPlanSummary) => void;
    onCancel: (plan: MealPlanSummary) => void;
    onHaveItAgain: (plan: MealPlanSummary) => void;
}) {
    return (
        <Card>
            <div className="flex items-baseline justify-between gap-2">
                <p className="text-xs font-semibold tracking-[0.14em] text-muted uppercase">
                    {day.label}
                </p>
                <time dateTime={day.date} className="text-xs text-muted">
                    {day.date}
                </time>
            </div>

            <div className="mt-2">
                {day.plans.length === 0 ? (
                    <p className="text-sm text-muted">Nothing planned.</p>
                ) : (
                    <div className="space-y-2">
                        {day.plans.map((plan) => (
                            <MealPlanCard
                                key={plan.id}
                                plan={plan}
                                onMarkEaten={onMarkEaten}
                                onSkip={onSkip}
                                onCancel={onCancel}
                                onHaveItAgain={onHaveItAgain}
                            />
                        ))}
                    </div>
                )}
            </div>
        </Card>
    );
}

function MealPlanCard({
    plan,
    onMarkEaten,
    onSkip,
    onCancel,
    onHaveItAgain,
}: {
    plan: MealPlanSummary;
    onMarkEaten: (plan: MealPlanSummary) => void;
    onSkip: (plan: MealPlanSummary) => void;
    onCancel: (plan: MealPlanSummary) => void;
    onHaveItAgain: (plan: MealPlanSummary) => void;
}) {
    const dishes = plan.dishes.map((dish) => dish.name).join(', ');

    return (
        <div className="rounded-xl border border-linen bg-background p-3">
            <div className="flex flex-wrap items-center gap-1.5">
                <Badge tone={statusTones[plan.status]}>{statusCopy[plan.status]}</Badge>
                <Badge tone="neutral">{kindCopy[plan.kind]}</Badge>
            </div>

            <p className="mt-2 text-sm font-medium text-ink">{dishes}</p>

            {plan.notes ? (
                <p className="mt-1 text-xs leading-relaxed text-muted">
                    {plan.notes}
                </p>
            ) : null}

            {plan.status === 'eaten' && plan.eaten_at ? (
                <p className="mt-1 text-xs text-muted">
                    Ate at {plan.eaten_at}
                </p>
            ) : null}

            {plan.status === 'planned' ? (
                <div className="mt-3 flex flex-wrap gap-2">
                    <Button size="sm" variant="secondary" onClick={() => onMarkEaten(plan)}>
                        Mark eaten
                    </Button>
                    <Button size="sm" variant="tertiary" onClick={() => onSkip(plan)}>
                        Skip
                    </Button>
                    <Button size="sm" variant="danger" onClick={() => onCancel(plan)}>
                        Cancel plan
                    </Button>
                </div>
            ) : null}

            {plan.status === 'eaten' ? (
                <div className="mt-3">
                    <Button size="sm" variant="secondary" onClick={() => onHaveItAgain(plan)}>
                        Have it again
                    </Button>
                </div>
            ) : null}
        </div>
    );
}

export default function Planner({
    start,
    days,
    mealTypeOptions,
    enabledMealTypes,
    calendarDays,
    menuItems,
}: PlannerProps) {
    const { errors } = usePage<SharedProps>().props;

    const [addOpen, setAddOpen] = useState(false);
    const [addDate, setAddDate] = useState(start);
    const [addMealType, setAddMealType] = useState<string>(
        enabledMealTypes[0] ?? 'dinner',
    );
    const [addKind, setAddKind] = useState<MealPlanKindValue>('home');
    const [addNotes, setAddNotes] = useState('');
    const [selectedDishes, setSelectedDishes] = useState<
        Record<number, boolean>
    >({});

    const firstDate = calendarDays[0]?.date ?? start;
    const lastDate = calendarDays[calendarDays.length - 1]?.date ?? start;
    const selectedDishCount = Object.values(selectedDishes).filter(Boolean)
        .length;

    function navigateWeek(delta: number) {
        router.get('/planner', {
            start: shiftDays(firstDate, delta),
            days,
        }, {
            preserveScroll: true,
            preserveState: true,
            replace: true,
        });
    }

    function toggleDish(id: number) {
        setSelectedDishes((current) => ({ ...current, [id]: !current[id] }));
    }

    function markEaten(plan: MealPlanSummary) {
        router.patch(
            `/calendar/plans/${plan.id}/status`,
            {
                status: 'eaten',
                version: plan.version,
            },
            { preserveScroll: true },
        );
    }

    function skipPlan(plan: MealPlanSummary) {
        router.patch(
            `/calendar/plans/${plan.id}/status`,
            {
                status: 'skipped',
                version: plan.version,
            },
            { preserveScroll: true },
        );
    }

    function cancelPlan(plan: MealPlanSummary) {
        router.delete(`/calendar/plans/${plan.id}`, {
            data: { version: plan.version },
            preserveScroll: true,
        });
    }

    function haveItAgain(plan: MealPlanSummary) {
        router.post(
            '/history/have-it-again',
            {
                source_meal_plan_id: plan.id,
                meal_date: shiftDays(plan.meal_date, 7),
                meal_type: plan.meal_type,
                replace: false,
            },
            { preserveScroll: true },
        );
    }

    function submitAdd(event: FormEvent) {
        event.preventDefault();

        const dishes = menuItems
            .filter((item) => selectedDishes[item.id])
            .map((item) => ({
                menu_item_id: item.id,
                role: 'main',
                name: item.name,
                description: item.description,
            }));

        if (dishes.length === 0) {
            return;
        }

        router.post(
            '/calendar/plans',
            {
                meal_date: addDate,
                meal_type: addMealType,
                kind: addKind,
                notes: addNotes.trim() || null,
                dishes,
            },
            {
                preserveScroll: true,
                preserveState: true,
                onSuccess: () => {
                    setAddOpen(false);
                    setSelectedDishes({});
                    setAddNotes('');
                },
            },
        );
    }

    return (
        <AppLayout title="Planner">
            <PageHeader
                eyebrow="The Calendar"
                title="Planner"
                description="Map out the week, or at least the next argument."
                actions={
                    <Button size="sm" onClick={() => setAddOpen(true)}>
                        <Plus aria-hidden="true" className="size-4" />
                        Plan a meal
                    </Button>
                }
            />

            {errors.version ? (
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
            ) : null}

            {errors.meal_plan ? (
                <Alert tone="error" title="Slot taken" className="mt-5">
                    <p>{errors.meal_plan}</p>
                </Alert>
            ) : null}

            {addOpen ? (
                <Card className="mt-5">
                    <h2 className="text-lg text-ink">Plan a meal</h2>
                    <p className="mt-1 text-sm text-muted">
                        One slot, one occasion, zero judgment.
                    </p>

                    <form
                        onSubmit={submitAdd}
                        className="mt-4 grid gap-4 sm:grid-cols-2"
                    >
                        <Field
                            id="plan-date"
                            label="Date"
                            error={errors.meal_date}
                            required
                        >
                            <TextInput
                                id="plan-date"
                                type="date"
                                value={addDate}
                                onChange={(event) => setAddDate(event.target.value)}
                                required
                            />
                        </Field>

                        <Field
                            id="plan-meal-type"
                            label="Meal type"
                            error={errors.meal_type}
                            required
                        >
                            <Select
                                id="plan-meal-type"
                                value={addMealType}
                                onChange={(event) => setAddMealType(event.target.value)}
                            >
                                {enabledMealTypes.map((mealType) => (
                                    <option key={mealType} value={mealType}>
                                        {mealTypeLabel(mealTypeOptions, mealType)}
                                    </option>
                                ))}
                            </Select>
                        </Field>

                        <Field
                            id="plan-kind"
                            label="Kind"
                            error={errors.kind}
                            required
                        >
                            <Select
                                id="plan-kind"
                                value={addKind}
                                onChange={(event) =>
                                    setAddKind(event.target.value as MealPlanKindValue)
                                }
                            >
                                {kindOptions.map((option) => (
                                    <option key={option.value} value={option.value}>
                                        {option.label}
                                    </option>
                                ))}
                            </Select>
                        </Field>

                        <Field
                            id="plan-notes"
                            label="Notes"
                            error={errors.notes}
                        >
                            <Textarea
                                id="plan-notes"
                                value={addNotes}
                                onChange={(event) => setAddNotes(event.target.value)}
                            />
                        </Field>

                        <div className="sm:col-span-2">
                            <p className="text-sm font-medium text-ink">Dishes</p>
                            <p className="mt-1 text-sm text-muted">
                                Pick from the Menu, or bring a whole new idea.
                            </p>
                            {errors.dishes ? (
                                <p
                                    role="alert"
                                    className="mt-1 text-sm font-medium text-danger"
                                >
                                    {errors.dishes}
                                </p>
                            ) : null}
                            <div className="mt-2 grid gap-2 sm:grid-cols-2">
                                {menuItems.length === 0 ? (
                                    <p className="text-sm text-muted">
                                        No ideas on the Menu yet. Add some in the
                                        Menu first.
                                    </p>
                                ) : (
                                    menuItems.map((item) => (
                                        <label
                                            key={item.id}
                                            className="flex items-center gap-2 rounded-xl border border-linen bg-background px-3 py-2 text-sm"
                                        >
                                            <input
                                                type="checkbox"
                                                className="size-4 accent-primary"
                                                checked={Boolean(selectedDishes[item.id])}
                                                onChange={() => toggleDish(item.id)}
                                            />
                                            <span className="text-ink">{item.name}</span>
                                        </label>
                                    ))
                                )}
                            </div>
                        </div>

                        <div className="flex flex-wrap items-center gap-2 sm:col-span-2">
                            <Button
                                type="submit"
                                disabled={selectedDishCount === 0}
                            >
                                <Plus aria-hidden="true" className="size-4" />
                                Schedule
                            </Button>
                            <Button
                                type="button"
                                variant="secondary"
                                onClick={() => setAddOpen(false)}
                            >
                                Close
                            </Button>
                        </div>
                    </form>
                </Card>
            ) : null}

            <Card className="mt-5">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 className="text-lg text-ink">This week's appetite</h2>
                        <p className="mt-1 text-sm text-muted">
                            {firstDate} through {lastDate}
                        </p>
                    </div>
                    <div className="flex items-center gap-2">
                        <Button
                            variant="secondary"
                            size="sm"
                            onClick={() => navigateWeek(-7)}
                        >
                            <ChevronLeft aria-hidden="true" className="size-4" />
                            Previous
                        </Button>
                        <Button
                            variant="secondary"
                            size="sm"
                            onClick={() => navigateWeek(7)}
                        >
                            Next
                            <ChevronRight aria-hidden="true" className="size-4" />
                        </Button>
                    </div>
                </div>

                <div className="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-7">
                    {calendarDays.map((day) => (
                        <DayCard
                            key={day.date}
                            day={day}
                            onMarkEaten={markEaten}
                            onSkip={skipPlan}
                            onCancel={cancelPlan}
                            onHaveItAgain={haveItAgain}
                        />
                    ))}
                </div>
            </Card>
        </AppLayout>
    );
}
