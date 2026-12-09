import { useState } from 'react';
import type { FormEvent } from 'react';
import { usePage, router } from '@inertiajs/react';
import { ChevronLeft, ChevronRight, Plus, Sparkles } from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { PageHeader } from '@/components/PageHeader';
import { PreviewPanel } from '@/components/planner/PreviewPanel';
import { Alert } from '@/components/ui/Alert';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card } from '@/components/ui/Card';
import { Checkbox, Field, Select, Textarea, TextInput } from '@/components/ui/Field';
import { postJson } from '@/lib/http';
import { mealTypeLabel } from '@/lib/menu';
import { formatDay, shiftDays } from '@/lib/dates';
import type {
    CalendarDay,
    MealPlanKindValue,
    MealPlanStatusValue,
    MealPlanSummary,
    Option,
    PlannerAvoid,
    PlannerPin,
    PlannerPreview,
    PlannerProps,
    PlannerReroll,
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
}: {
    day: CalendarDay;
    onMarkEaten: (plan: MealPlanSummary) => void;
    onSkip: (plan: MealPlanSummary) => void;
    onCancel: (plan: MealPlanSummary) => void;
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
}: {
    plan: MealPlanSummary;
    onMarkEaten: (plan: MealPlanSummary) => void;
    onSkip: (plan: MealPlanSummary) => void;
    onCancel: (plan: MealPlanSummary) => void;
}) {
    const dishes = plan.dishes.map((dish) => dish.name).join(', ');

    return (
        <div className="rounded-xl border border-linen bg-background p-3">
            <div className="flex flex-wrap items-center gap-1.5">
                <Badge tone={statusTones[plan.status]}>{statusCopy[plan.status]}</Badge>
                <Badge tone="neutral">{kindCopy[plan.kind]}</Badge>
                {plan.is_locked ? <Badge tone="sage">Locked</Badge> : null}
            </div>

            <p className="mt-2 text-sm font-medium text-ink">
                {dishes === '' ? 'No dishes. Just a decision.' : dishes}
            </p>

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
    planning,
    planningOptions,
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

    const [generatorOpen, setGeneratorOpen] = useState(false);
    const [genStart, setGenStart] = useState(start);
    const [genDuration, setGenDuration] = useState<number>(
        planning.default_duration,
    );
    const [genMealType, setGenMealType] = useState<string>(
        enabledMealTypes[0] ?? 'dinner',
    );
    const [genRepeatDays, setGenRepeatDays] = useState<number>(
        planning.repeat_days,
    );
    const [genQuick, setGenQuick] = useState(planning.prefer_quick_weekdays);
    const [genVariety, setGenVariety] = useState(planning.prefer_variety);
    const [genFavorites, setGenFavorites] = useState(planning.prefer_favorites);
    const [genLeftovers, setGenLeftovers] = useState(planning.include_leftovers);
    const [genReplace, setGenReplace] = useState(false);

    const [preview, setPreview] = useState<PlannerPreview | null>(null);
    const [locked, setLocked] = useState<Record<string, boolean>>({});
    const [generating, setGenerating] = useState(false);
    const [saving, setSaving] = useState(false);
    const [generatorError, setGeneratorError] = useState<string | null>(null);
    const [rerollNotice, setRerollNotice] = useState<{
        meal_date: string;
        name: string | null;
    } | null>(null);

    const firstDate = calendarDays[0]?.date ?? start;
    const lastDate = calendarDays[calendarDays.length - 1]?.date ?? start;
    const selectedDishCount = Object.values(selectedDishes).filter(Boolean)
        .length;
    const canSchedule = addKind === 'home' ? selectedDishCount > 0 : true;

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

        if (addKind === 'home' && dishes.length === 0) {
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

    /**
     * Pins are the preview entries the client wants kept. Locked entries
     * survive a full regeneration; a reroll pins everything except the day
     * being replaced. Leftover nights are pinned by kind because they have no
     * menu idea to identify them.
     */
    async function requestPreview(
        pins: PlannerPin[],
        overrides: Partial<{
            repeat_days: number;
            replace_unlocked: boolean;
            avoid: PlannerAvoid[];
            reroll: PlannerReroll;
        }> = {},
    ) {
        setGenerating(true);
        setGeneratorError(null);

        try {
            const result = await postJson<PlannerPreview>('/planner/preview', {
                start_date: genStart,
                days: genDuration,
                meal_type: genMealType,
                repeat_days: overrides.repeat_days ?? genRepeatDays,
                prefer_quick_weekdays: genQuick,
                prefer_variety: genVariety,
                prefer_favorites: genFavorites,
                include_leftovers: genLeftovers,
                replace_unlocked: overrides.replace_unlocked ?? genReplace,
                seed: Date.now() % 2147483647,
                pinned: pins,
                avoid: overrides.avoid ?? [],
            });

            setPreview(result);

            // Reroll only "worked" if that day actually changed. When nothing
            // else fits, say so rather than looking like a broken button.
            const rerolled = overrides.reroll
                ? result.entries.find(
                      (entry) => entry.meal_date === overrides.reroll?.meal_date,
                  )
                : undefined;

            setRerollNotice(
                overrides.reroll &&
                    rerolled &&
                    rerolled.menu_item_id ===
                        overrides.reroll.previous_menu_item_id &&
                    rerolled.kind === overrides.reroll.previous_kind
                    ? { meal_date: rerolled.meal_date, name: rerolled.name }
                    : null,
            );

            // Keep a lock only while the entry it protected still exists.
            const nextLocked: Record<string, boolean> = {};

            for (const entry of result.entries) {
                if (locked[entry.meal_date]) {
                    nextLocked[entry.meal_date] = true;
                }
            }

            setLocked(nextLocked);
        } catch (error) {
            setGeneratorError(
                error instanceof Error
                    ? error.message
                    : 'That did not work. Try again.',
            );
        } finally {
            setGenerating(false);
        }
    }

    function pinList(entries: PlannerPreview['entries']): PlannerPin[] {
        return entries.map((entry) => ({
            meal_date: entry.meal_date,
            menu_item_id: entry.menu_item_id,
            kind: entry.kind,
        }));
    }

    function generate() {
        const pins = preview
            ? pinList(preview.entries.filter((entry) => locked[entry.meal_date]))
            : [];

        void requestPreview(pins);
    }

    function reroll(mealDate: string) {
        if (!preview || locked[mealDate]) {
            return;
        }

        const current = preview.entries.find(
            (entry) => entry.meal_date === mealDate,
        );

        const pins = pinList(
            preview.entries.filter((entry) => entry.meal_date !== mealDate),
        );

        void requestPreview(pins, {
            avoid:
                current === undefined
                    ? []
                    : current.kind === 'leftovers'
                      ? [
                            {
                                meal_date: mealDate,
                                menu_item_id: null,
                                kind: 'leftovers' as const,
                            },
                        ]
                      : [
                            {
                                meal_date: mealDate,
                                menu_item_id: current.menu_item_id,
                                kind: 'home' as const,
                            },
                        ],
            reroll: {
                meal_date: mealDate,
                previous_menu_item_id: current?.menu_item_id ?? null,
                previous_kind: current?.kind ?? 'home',
            },
        });
    }

    function relaxRepeatWindow() {
        if (!preview) {
            return;
        }

        setGenRepeatDays(preview.relaxation?.repeat_days ?? 0);
        void requestPreview([], { repeat_days: preview.relaxation?.repeat_days ?? 0 });
    }

    function toggleLock(mealDate: string) {
        setLocked((current) => ({
            ...current,
            [mealDate]: !current[mealDate],
        }));
    }

    function commitPreview() {
        if (!preview) {
            return;
        }

        setSaving(true);

        router.post(
            '/planner/commit',
            {
                start_date: preview.start_date,
                days: preview.days,
                meal_type: preview.meal_type,
                repeat_days: preview.repeat_days,
                entries: preview.entries.map((entry) => ({
                    meal_date: entry.meal_date,
                    meal_type: entry.meal_type,
                    kind: entry.kind,
                    menu_item_id: entry.menu_item_id,
                    replaces_meal_plan_id: entry.replaces_meal_plan_id,
                    replaces_version: entry.replaces_version,
                })),
            },
            {
                preserveScroll: true,
                preserveState: true,
                onSuccess: () => {
                    setPreview(null);
                    setLocked({});
                    setGeneratorOpen(false);
                },
                onFinish: () => setSaving(false),
            },
        );
    }

    function discardPreview() {
        setPreview(null);
        setLocked({});
        setGeneratorError(null);
        setRerollNotice(null);
    }

    return (
        <AppLayout title="Planner">
            <PageHeader
                eyebrow="The Calendar"
                title="Planner"
                description="Map out the week, or at least the next argument."
                actions={
                    <>
                        <Button
                            size="sm"
                            variant="secondary"
                            onClick={() => {
                                setGeneratorOpen(true);
                                setGeneratorError(null);
                            }}
                        >
                            <Sparkles aria-hidden="true" className="size-4" />
                            Figure it out for me
                        </Button>
                        <Button size="sm" onClick={() => setAddOpen(true)}>
                            <Plus aria-hidden="true" className="size-4" />
                            Plan a meal
                        </Button>
                    </>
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

            {errors.planner ? (
                <Alert tone="error" title="Calendar moved" className="mt-5">
                    <p>{errors.planner}</p>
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

            {generatorOpen ? (
                <Card className="mt-5">
                    <h2 className="text-lg text-ink">Figure it out for me</h2>
                    <p className="mt-1 text-sm text-muted">
                        A suggestion, not a commitment. Nothing is saved until
                        you confirm it.
                    </p>

                    <div className="mt-4 grid gap-4 sm:grid-cols-2">
                        <Field id="generate-start" label="Start date" required>
                            <TextInput
                                id="generate-start"
                                type="date"
                                value={genStart}
                                onChange={(event) => setGenStart(event.target.value)}
                            />
                        </Field>

                        <Field id="generate-duration" label="Duration" required>
                            <Select
                                id="generate-duration"
                                value={String(genDuration)}
                                onChange={(event) =>
                                    setGenDuration(Number(event.target.value))
                                }
                            >
                                {planningOptions.durations.map((option) => (
                                    <option key={option.value} value={option.value}>
                                        {option.label}
                                    </option>
                                ))}
                            </Select>
                        </Field>

                        <Field id="generate-meal-type" label="Meal type" required>
                            <Select
                                id="generate-meal-type"
                                value={genMealType}
                                onChange={(event) => setGenMealType(event.target.value)}
                            >
                                {enabledMealTypes.map((mealType) => (
                                    <option key={mealType} value={mealType}>
                                        {mealTypeLabel(mealTypeOptions, mealType)}
                                    </option>
                                ))}
                            </Select>
                        </Field>

                        <Field
                            id="generate-repeat"
                            label="Repeat window"
                            hint="The minimum gap between the same main course."
                        >
                            <Select
                                id="generate-repeat"
                                value={String(genRepeatDays)}
                                onChange={(event) =>
                                    setGenRepeatDays(Number(event.target.value))
                                }
                            >
                                {planningOptions.repeatWindows.map((option) => (
                                    <option key={option.value} value={option.value}>
                                        {option.label}
                                    </option>
                                ))}
                            </Select>
                        </Field>

                        <div className="grid gap-2 sm:col-span-2 sm:grid-cols-2">
                            <Checkbox
                                id="generate-quick"
                                label="Prefer quick meals on weekdays"
                                checked={genQuick}
                                onChange={() => setGenQuick((value) => !value)}
                            />
                            <Checkbox
                                id="generate-variety"
                                label="Prefer variety"
                                checked={genVariety}
                                onChange={() => setGenVariety((value) => !value)}
                            />
                            <Checkbox
                                id="generate-favorites"
                                label="Lean on favorites"
                                checked={genFavorites}
                                onChange={() => setGenFavorites((value) => !value)}
                            />
                            <Checkbox
                                id="generate-leftovers"
                                label="Give me a leftover night"
                                checked={genLeftovers}
                                onChange={() => setGenLeftovers((value) => !value)}
                            />
                            <Checkbox
                                id="generate-replace"
                                label="Replace unlocked planned meals"
                                checked={genReplace}
                                onChange={() => setGenReplace((value) => !value)}
                            />
                        </div>
                    </div>

                    {planning.excluded_count > 0 ? (
                        <p className="mt-3 text-sm text-muted">
                            {planning.excluded_count}{' '}
                            {planning.excluded_count === 1 ? 'idea is' : 'ideas are'}{' '}
                            excluded in your planning settings. Exclusions are
                            never relaxed.
                        </p>
                    ) : null}

                    {generatorError ? (
                        <Alert tone="error" className="mt-4" live>
                            {generatorError}
                        </Alert>
                    ) : null}

                    <div className="mt-5 flex flex-wrap items-center gap-2">
                        <Button onClick={generate} disabled={generating}>
                            <Sparkles aria-hidden="true" className="size-4" />
                            {generating
                                ? 'Thinking…'
                                : preview
                                  ? 'Generate again'
                                  : 'Figure it out'}
                        </Button>
                        <Button
                            type="button"
                            variant="secondary"
                            onClick={() => {
                                setGeneratorOpen(false);
                                discardPreview();
                            }}
                        >
                            Close
                        </Button>
                    </div>
                </Card>
            ) : null}

            {preview ? (
                <PreviewPanel
                    preview={preview}
                    locked={locked}
                    busy={generating || saving}
                    rerollNotice={rerollNotice}
                    onToggleLock={toggleLock}
                    onReroll={reroll}
                    onCommit={commitPreview}
                    onCancel={discardPreview}
                    onRelax={relaxRepeatWindow}
                />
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

                        {addKind === 'no_meal' ? null : (
                            <div className="sm:col-span-2">
                                <p className="text-sm font-medium text-ink">
                                    Dishes
                                </p>
                                <p className="mt-1 text-sm text-muted">
                                    {addKind === 'home'
                                        ? 'Pick from the Menu, or bring a whole new idea.'
                                        : 'Optional. Add dishes if you know what they are.'}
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
                        )}

                        <div className="flex flex-wrap items-center gap-2 sm:col-span-2">
                            <Button type="submit" disabled={!canSchedule}>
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
                        />
                    ))}
                </div>
            </Card>
        </AppLayout>
    );
}
