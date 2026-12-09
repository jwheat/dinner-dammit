import { Lock, LockOpen, RefreshCw, Sparkles, X } from 'lucide-react';
import { Alert } from '@/components/ui/Alert';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardDescription, CardTitle } from '@/components/ui/Card';
import { formatDay } from '@/lib/dates';
import type {
    PlannerEntry,
    PlannerPreservedReason,
    PlannerPreview,
} from '@/types';

const preservedCopy: Record<PlannerPreservedReason, string> = {
    completed: 'already eaten',
    skipped: 'skipped',
    locked: 'locked',
    not_at_home: 'eating out or no meal',
    already_planned: 'already planned',
};

function entryLabel(entry: PlannerEntry): string {
    if (entry.kind === 'leftovers') {
        return 'Previously on Dinner…';
    }

    return entry.name ?? 'Something';
}

export function PreviewPanel({
    preview,
    locked,
    busy,
    rerollNotice,
    onToggleLock,
    onReroll,
    onCommit,
    onCancel,
    onRelax,
}: {
    preview: PlannerPreview;
    locked: Record<string, boolean>;
    busy: boolean;
    rerollNotice: { meal_date: string; name: string | null } | null;
    onToggleLock: (mealDate: string) => void;
    onReroll: (mealDate: string) => void;
    onCommit: () => void;
    onCancel: () => void;
    onRelax: () => void;
}) {
    const gapMessages = new Map<string, string[]>();

    for (const gap of preview.gaps) {
        const dates = gapMessages.get(gap.message) ?? [];
        dates.push(gap.meal_date);
        gapMessages.set(gap.message, dates);
    }

    const preservedCounts = preview.preserved.reduce<Record<string, number>>(
        (counts, item) => {
            counts[item.reason] = (counts[item.reason] ?? 0) + 1;

            return counts;
        },
        {},
    );

    return (
        <Card className="mt-5">
            <div className="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <CardTitle>The proposal</CardTitle>
                    <CardDescription>
                        {formatDay(preview.start_date)} through{' '}
                        {formatDay(preview.end_date)}. Nothing is saved until
                        you say so.
                    </CardDescription>
                </div>
                <Badge tone="sage">
                    {preview.summary.filled} of {preview.summary.slots} filled
                </Badge>
            </div>

            {rerollNotice ? (
                <Alert tone="info" className="mt-4" live>
                    Nothing else fits {formatDay(rerollNotice.meal_date)} right
                    now, so it is still{' '}
                    <strong className="font-semibold">
                        {rerollNotice.name ?? 'a leftover night'}
                    </strong>
                    . Everything else on the Menu is blocked by your repeat
                    window or your exclusions. Add another idea, lock it and
                    move on, or widen the repeat window.
                </Alert>
            ) : null}

            {preview.entries.length > 0 ? (
                <ul className="mt-4 divide-y divide-linen">
                    {preview.entries.map((entry) => {
                        const isLocked = Boolean(locked[entry.meal_date]);

                        return (
                            <li
                                key={entry.meal_date}
                                className="flex flex-wrap items-center justify-between gap-3 py-3"
                            >
                                <div className="min-w-0">
                                    <p className="text-xs font-semibold tracking-[0.14em] text-muted uppercase">
                                        {formatDay(entry.meal_date)}
                                    </p>
                                    <p className="mt-1 flex flex-wrap items-center gap-1.5 text-sm font-medium text-ink">
                                        {entryLabel(entry)}
                                        {entry.is_favorite ? (
                                            <Badge tone="mustard">Favorite</Badge>
                                        ) : null}
                                        {entry.replaces_meal_plan_id !== null ? (
                                            <Badge tone="primary">Replaces</Badge>
                                        ) : null}
                                        {isLocked ? (
                                            <Badge tone="sage">Locked</Badge>
                                        ) : null}
                                    </p>
                                    {entry.category_label || entry.estimated_minutes ? (
                                        <p className="mt-1 text-xs text-muted">
                                            {[
                                                entry.category_label,
                                                entry.estimated_minutes
                                                    ? `${entry.estimated_minutes} min`
                                                    : null,
                                            ]
                                                .filter(Boolean)
                                                .join(' · ')}
                                        </p>
                                    ) : null}
                                </div>

                                <div className="flex flex-wrap gap-2">
                                    <Button
                                        size="sm"
                                        variant="secondary"
                                        onClick={() => onToggleLock(entry.meal_date)}
                                        disabled={busy}
                                        aria-pressed={isLocked}
                                    >
                                        {isLocked ? (
                                            <Lock aria-hidden="true" className="size-4" />
                                        ) : (
                                            <LockOpen
                                                aria-hidden="true"
                                                className="size-4"
                                            />
                                        )}
                                        {isLocked ? 'Unlock' : 'Lock'}
                                    </Button>
                                    <Button
                                        size="sm"
                                        variant="tertiary"
                                        onClick={() => onReroll(entry.meal_date)}
                                        disabled={busy || isLocked}
                                        title={
                                            isLocked
                                                ? 'Unlock this day before rerolling it.'
                                                : undefined
                                        }
                                    >
                                        <RefreshCw
                                            aria-hidden="true"
                                            className="size-4"
                                        />
                                        Nah, something else.
                                    </Button>
                                </div>
                            </li>
                        );
                    })}
                </ul>
            ) : (
                <p className="mt-4 text-sm text-muted">
                    Nothing could be suggested. The reasons are below rather than
                    quietly relaxing your rules.
                </p>
            )}

            {preview.gaps.length > 0 ? (
                <Alert tone="warning" title="Gaps, explained" className="mt-4">
                    <ul className="space-y-1.5">
                        {[...gapMessages.entries()].map(([message, dates]) => (
                            <li key={message}>
                                {message}{' '}
                                <span className="text-muted">
                                    ({dates.length}{' '}
                                    {dates.length === 1 ? 'day' : 'days'}:{' '}
                                    {dates.map((date) => formatDay(date)).join(', ')})
                                </span>
                            </li>
                        ))}
                    </ul>
                    {preview.relaxation ? (
                        <Button
                            size="sm"
                            variant="secondary"
                            className="mt-3"
                            onClick={onRelax}
                            disabled={busy}
                        >
                            <Sparkles aria-hidden="true" className="size-4" />
                            {preview.relaxation.label}
                        </Button>
                    ) : null}
                </Alert>
            ) : null}

            {preview.preserved.length > 0 ? (
                <p className="mt-4 text-sm text-muted">
                    Left alone:{' '}
                    {Object.entries(preservedCounts)
                        .map(
                            ([reason, count]) =>
                                `${count} ${preservedCopy[reason as PlannerPreservedReason] ?? reason}`,
                        )
                        .join(', ')}
                    .
                </p>
            ) : null}

            <div className="mt-5 flex flex-wrap items-center gap-2">
                <Button onClick={onCommit} disabled={busy || preview.entries.length === 0}>
                    <Sparkles aria-hidden="true" className="size-4" />
                    {busy ? 'Saving…' : 'Save these plans'}
                </Button>
                <Button
                    variant="secondary"
                    onClick={onCancel}
                    disabled={busy}
                >
                    <X aria-hidden="true" className="size-4" />
                    Cancel
                </Button>
            </div>
        </Card>
    );
}
