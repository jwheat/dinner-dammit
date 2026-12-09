import type { FormEvent } from 'react';
import { useMemo, useState } from 'react';
import { router, useForm, usePage } from '@inertiajs/react';
import {
    Check,
    Copy,
    DoorOpen,
    Mail,
    ShieldCheck,
    Trash2,
    UserMinus,
    UserPlus,
} from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { PageHeader } from '@/components/PageHeader';
import { Avatar } from '@/components/Avatar';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardDescription, CardTitle } from '@/components/ui/Card';
import { Alert } from '@/components/ui/Alert';
import { Dialog } from '@/components/ui/Dialog';
import { Checkbox, Field, Select, TextInput } from '@/components/ui/Field';
import { listTimezones, timezoneLabel } from '@/lib/timezones';
import type { MealTypeValue, NumberOption, Option, SharedProps } from '@/types';

interface Member {
    id: number;
    name: string;
    email: string;
    role: 'owner' | 'member';
    is_self: boolean;
    is_verified: boolean;
}

interface PendingInvitation {
    id: number;
    email: string;
    expires_at: string;
}

interface PlanningSettings {
    version: number;
    default_duration: number;
    repeat_days: number;
    prefer_quick_weekdays: boolean;
    prefer_variety: boolean;
    prefer_favorites: boolean;
    include_leftovers: boolean;
    excluded_menu_item_ids: number[];
    excluded_tag_ids: number[];
}

interface KitchenProps {
    household: {
        id: number;
        name: string;
        timezone: string;
        version: number;
        enabled_meal_types: MealTypeValue[];
    };
    members: Member[];
    invitations: PendingInvitation[];
    can_manage: boolean;
    current_user_id: number;
    invitation_url: string | null;
    mealTypeOptions: Option[];
    planning: PlanningSettings;
    planningOptions: {
        durations: NumberOption[];
        repeatWindows: NumberOption[];
    };
    menuItemOptions: Array<{
        id: number;
        name: string;
        category_label: string;
    }>;
    tagOptions: Array<{ id: number; name: string }>;
}

type ConfirmAction =
    | { kind: 'delete' }
    | { kind: 'leave' }
    | { kind: 'remove'; member: Member }
    | { kind: 'revoke'; invitation: PendingInvitation };

const dateFormatter = new Intl.DateTimeFormat(undefined, {
    dateStyle: 'medium',
});

export default function Kitchen({
    household,
    members,
    invitations,
    can_manage,
    invitation_url: invitationUrl,
    mealTypeOptions,
    planning,
    planningOptions,
    menuItemOptions,
    tagOptions,
}: KitchenProps) {
    const { households } = usePage<SharedProps>().props;

    const timezones = useMemo(() => {
        const zones = listTimezones();

        if (!zones.includes(household.timezone)) {
            zones.unshift(household.timezone);
        }

        return zones;
    }, [household.timezone]);

    const settingsForm = useForm({
        name: household.name,
        timezone: household.timezone,
        version: household.version,
    });

    const mealTypesForm = useForm({
        meal_types: household.enabled_meal_types,
        version: household.version,
    });

    const inviteForm = useForm({ email: '' });

    const planningForm = useForm({
        default_duration: planning.default_duration,
        repeat_days: planning.repeat_days,
        prefer_quick_weekdays: planning.prefer_quick_weekdays,
        prefer_variety: planning.prefer_variety,
        prefer_favorites: planning.prefer_favorites,
        include_leftovers: planning.include_leftovers,
        version: planning.version,
    });

    const exclusionForm = useForm({
        menu_item_ids: planning.excluded_menu_item_ids,
        tag_ids: planning.excluded_tag_ids,
        version: planning.version,
    });

    const [confirmAction, setConfirmAction] = useState<ConfirmAction | null>(
        null,
    );
    const [confirmation, setConfirmation] = useState('');
    const [working, setWorking] = useState(false);
    const [copied, setCopied] = useState(false);

    function saveSettings(event: FormEvent) {
        event.preventDefault();
        settingsForm.patch(`/households/${household.id}`, {
            preserveScroll: true,
            onSuccess: (page) => {
                const updated = page.props.household as
                    | KitchenProps['household']
                    | undefined;

                if (updated) {
                    settingsForm.setData({
                        name: updated.name,
                        timezone: updated.timezone,
                        version: updated.version,
                    });
                    mealTypesForm.setData({
                        meal_types: updated.enabled_meal_types,
                        version: updated.version,
                    });
                }
            },
        });
    }

    function saveMealTypes(event: FormEvent) {
        event.preventDefault();

        mealTypesForm.patch(`/households/${household.id}/meal-types`, {
            preserveScroll: true,
            onSuccess: (page) => {
                const updated = page.props.household as
                    | KitchenProps['household']
                    | undefined;

                if (updated) {
                    mealTypesForm.setData({
                        meal_types: updated.enabled_meal_types,
                        version: updated.version,
                    });
                    settingsForm.setData('version', updated.version);
                }
            },
        });
    }

    function toggleMealType(value: MealTypeValue) {
        const current = mealTypesForm.data.meal_types;

        mealTypesForm.setData(
            'meal_types',
            current.includes(value)
                ? current.filter((mealType) => mealType !== value)
                : [...current, value],
        );
    }

    function savePlanningPreferences(event: FormEvent) {
        event.preventDefault();

        planningForm.patch('/kitchen/planning', {
            preserveScroll: true,
            onSuccess: (page) => {
                const updated = page.props.planning as
                    | PlanningSettings
                    | undefined;

                if (updated) {
                    planningForm.setData({
                        default_duration: updated.default_duration,
                        repeat_days: updated.repeat_days,
                        prefer_quick_weekdays: updated.prefer_quick_weekdays,
                        prefer_variety: updated.prefer_variety,
                        prefer_favorites: updated.prefer_favorites,
                        include_leftovers: updated.include_leftovers,
                        version: updated.version,
                    });
                    exclusionForm.setData('version', updated.version);
                }
            },
        });
    }

    function saveExclusions(event: FormEvent) {
        event.preventDefault();

        exclusionForm.patch('/kitchen/planning/exclusions', {
            preserveScroll: true,
            onSuccess: (page) => {
                const updated = page.props.planning as
                    | PlanningSettings
                    | undefined;

                if (updated) {
                    exclusionForm.setData({
                        menu_item_ids: updated.excluded_menu_item_ids,
                        tag_ids: updated.excluded_tag_ids,
                        version: updated.version,
                    });
                    planningForm.setData('version', updated.version);
                }
            },
        });
    }

    function toggleExcluded(collection: 'menu_item_ids' | 'tag_ids', id: number) {
        const current = exclusionForm.data[collection];

        exclusionForm.setData(
            collection,
            current.includes(id)
                ? current.filter((value) => value !== id)
                : [...current, id],
        );
    }

    function sendInvitation(event: FormEvent) {
        event.preventDefault();
        inviteForm.post(`/households/${household.id}/invitations`, {
            preserveScroll: true,
            onSuccess: () => inviteForm.reset(),
        });
    }

    function closeConfirm() {
        setConfirmAction(null);
        setConfirmation('');
        setWorking(false);
    }

    function runConfirm() {
        if (!confirmAction) {
            return;
        }

        setWorking(true);

        const options = {
            preserveScroll: true,
            onSuccess: () => closeConfirm(),
            onError: () => setWorking(false),
            onFinish: () => setWorking(false),
        };

        switch (confirmAction.kind) {
            case 'delete':
                router.delete(`/households/${household.id}`, options);
                break;
            case 'leave':
                router.post(`/households/${household.id}/leave`, {}, options);
                break;
            case 'remove':
                router.delete(
                    `/households/${household.id}/members/${confirmAction.member.id}`,
                    options,
                );
                break;
            case 'revoke':
                router.delete(
                    `/households/${household.id}/invitations/${confirmAction.invitation.id}`,
                    options,
                );
                break;
        }
    }

    async function copyInvitationUrl() {
        if (!invitationUrl) {
            return;
        }

        try {
            await navigator.clipboard.writeText(invitationUrl);
            setCopied(true);
            window.setTimeout(() => setCopied(false), 2000);
        } catch {
            setCopied(false);
        }
    }

    const deleteConfirmed = confirmation.trim() === household.name;

    const dialogCopy = (() => {
        if (!confirmAction) {
            return { title: '', description: undefined };
        }

        switch (confirmAction.kind) {
            case 'delete':
                return {
                    title: `Delete ${household.name}?`,
                    description:
                        'This permanently removes the Kitchen, its memberships and invitations. This cannot be undone.',
                };
            case 'leave':
                return {
                    title: `Leave ${household.name}?`,
                    description:
                        'You will lose access to this Kitchen and its data. You can only rejoin with a new invitation.',
                };
            case 'remove':
                return {
                    title: `Remove ${confirmAction.member.name}?`,
                    description:
                        'They will lose access to this Kitchen. You can invite them again later.',
                };
            case 'revoke':
                return {
                    title: 'Revoke this invitation?',
                    description: `The link sent to ${confirmAction.invitation.email} will stop working.`,
                };
        }
    })();

    return (
        <AppLayout title="Kitchen">
            <PageHeader
                eyebrow="The Kitchen"
                title={household.name}
                description="People, permissions and the settings that keep dinner moving."
            />

            <div className="mt-6 grid gap-5 lg:grid-cols-[1.15fr_0.85fr]">
                <div className="space-y-5">
                    <Card>
                        <div className="flex items-center justify-between gap-3">
                            <CardTitle>Household settings</CardTitle>
                            <Badge tone="sage">
                                <ShieldCheck
                                    aria-hidden="true"
                                    className="size-3"
                                />
                                {can_manage ? 'Owner' : 'Member'}
                            </Badge>
                        </div>

                        {can_manage ? (
                            <form
                                onSubmit={saveSettings}
                                className="mt-4 space-y-4"
                                noValidate
                            >
                                <Field
                                    id="household-name"
                                    label="Kitchen name"
                                    error={settingsForm.errors.name}
                                    required
                                >
                                    <TextInput
                                        id="household-name"
                                        value={settingsForm.data.name}
                                        error={settingsForm.errors.name}
                                        onChange={(event) =>
                                            settingsForm.setData(
                                                'name',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </Field>

                                <Field
                                    id="household-timezone"
                                    label="Timezone"
                                    error={settingsForm.errors.timezone}
                                    hint="Changing this never shifts dates you've already planned."
                                    required
                                >
                                    <Select
                                        id="household-timezone"
                                        value={settingsForm.data.timezone}
                                        error={settingsForm.errors.timezone}
                                        hint="Changing this never shifts dates you've already planned."
                                        onChange={(event) =>
                                            settingsForm.setData(
                                                'timezone',
                                                event.target.value,
                                            )
                                        }
                                    >
                                        {timezones.map((timezone) => (
                                            <option
                                                key={timezone}
                                                value={timezone}
                                            >
                                                {timezoneLabel(timezone)}
                                            </option>
                                        ))}
                                    </Select>
                                </Field>

                                <Button
                                    type="submit"
                                    disabled={settingsForm.processing}
                                >
                                    {settingsForm.processing
                                        ? 'Saving…'
                                        : 'Save settings'}
                                </Button>

                                {settingsForm.errors.version && (
                                    <Alert tone="error">
                                        {settingsForm.errors.version}
                                    </Alert>
                                )}
                            </form>
                        ) : (
                            <dl className="mt-4 space-y-3 text-sm">
                                <div>
                                    <dt className="text-muted">Kitchen name</dt>
                                    <dd className="font-medium text-ink">
                                        {household.name}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-muted">Timezone</dt>
                                    <dd className="font-medium text-ink">
                                        {timezoneLabel(household.timezone)}
                                    </dd>
                                </div>
                                <p className="pt-1 text-muted">
                                    Only the owner can change these settings.
                                </p>
                            </dl>
                        )}
                    </Card>

                    <Card>
                        <div className="flex items-center justify-between gap-3">
                            <CardTitle>Meal types</CardTitle>
                            {mealTypesForm.errors.version && (
                                <Badge tone="danger">Reload needed</Badge>
                            )}
                        </div>
                        <CardDescription>
                            Dinner is the default. Turn on other meals only if
                            your household actually plans them. Disabling a type
                            never deletes existing meals or ideas.
                        </CardDescription>

                        {can_manage ? (
                            <form
                                onSubmit={saveMealTypes}
                                className="mt-4 space-y-3"
                                noValidate
                            >
                                <div className="grid grid-cols-2 gap-2">
                                    {mealTypeOptions.map((option) => {
                                        const value =
                                            option.value as MealTypeValue;
                                        const checked =
                                            mealTypesForm.data.meal_types.includes(
                                                value,
                                            );

                                        return (
                                            <Checkbox
                                                key={value}
                                                id={`meal-type-${value}`}
                                                label={option.label}
                                                checked={checked}
                                                disabled={
                                                    checked &&
                                                    mealTypesForm.data
                                                        .meal_types.length === 1
                                                }
                                                onChange={() =>
                                                    toggleMealType(value)
                                                }
                                            />
                                        );
                                    })}
                                </div>

                                <p className="text-sm text-muted">
                                    At least one stays enabled. Dinner is the
                                    usual suspect.
                                </p>

                                {mealTypesForm.errors.meal_types && (
                                    <Alert tone="error">
                                        {mealTypesForm.errors.meal_types}
                                    </Alert>
                                )}

                                {mealTypesForm.errors.version && (
                                    <Alert tone="error">
                                        {mealTypesForm.errors.version}
                                    </Alert>
                                )}

                                <Button
                                    type="submit"
                                    disabled={
                                        mealTypesForm.processing ||
                                        mealTypesForm.data.meal_types.length ===
                                            0
                                    }
                                >
                                    {mealTypesForm.processing
                                        ? 'Saving…'
                                        : 'Save meal types'}
                                </Button>
                            </form>
                        ) : (
                            <ul className="mt-4 flex flex-wrap gap-1.5">
                                {mealTypeOptions
                                    .filter((option) =>
                                        household.enabled_meal_types.includes(
                                            option.value as MealTypeValue,
                                        ),
                                    )
                                    .map((option) => (
                                        <li key={option.value}>
                                            <Badge tone="sage">
                                                {option.label}
                                            </Badge>
                                        </li>
                                    ))}
                            </ul>
                        )}
                    </Card>

                    <Card>
                        <div className="flex items-center justify-between gap-3">
                            <CardTitle>Planning</CardTitle>
                            {planningForm.errors.version ||
                            exclusionForm.errors.version ? (
                                <Badge tone="danger">Reload needed</Badge>
                            ) : (
                                <Badge tone="sage">Shared</Badge>
                            )}
                        </div>
                        <CardDescription>
                            Defaults for "Figure it out for me". Everyone in the
                            Kitchen can change these, and any single run can
                            override them.
                        </CardDescription>

                        <form
                            onSubmit={savePlanningPreferences}
                            className="mt-4 space-y-4"
                            noValidate
                        >
                            <div className="grid gap-4 sm:grid-cols-2">
                                <Field
                                    id="planning-duration"
                                    label="Default duration"
                                    error={planningForm.errors.default_duration}
                                >
                                    <Select
                                        id="planning-duration"
                                        value={String(
                                            planningForm.data.default_duration,
                                        )}
                                        onChange={(event) =>
                                            planningForm.setData(
                                                'default_duration',
                                                Number(event.target.value),
                                            )
                                        }
                                    >
                                        {planningOptions.durations.map(
                                            (option) => (
                                                <option
                                                    key={option.value}
                                                    value={option.value}
                                                >
                                                    {option.label}
                                                </option>
                                            ),
                                        )}
                                    </Select>
                                </Field>

                                <Field
                                    id="planning-repeat"
                                    label="Repeat window"
                                    error={planningForm.errors.repeat_days}
                                    hint="The minimum gap between the same main course."
                                >
                                    <Select
                                        id="planning-repeat"
                                        value={String(
                                            planningForm.data.repeat_days,
                                        )}
                                        onChange={(event) =>
                                            planningForm.setData(
                                                'repeat_days',
                                                Number(event.target.value),
                                            )
                                        }
                                    >
                                        {planningOptions.repeatWindows.map(
                                            (option) => (
                                                <option
                                                    key={option.value}
                                                    value={option.value}
                                                >
                                                    {option.label}
                                                </option>
                                            ),
                                        )}
                                    </Select>
                                </Field>
                            </div>

                            <div className="grid gap-2 sm:grid-cols-2">
                                <Checkbox
                                    id="planning-quick"
                                    label="Prefer quick meals on weekdays"
                                    checked={
                                        planningForm.data.prefer_quick_weekdays
                                    }
                                    onChange={() =>
                                        planningForm.setData(
                                            'prefer_quick_weekdays',
                                            !planningForm.data
                                                .prefer_quick_weekdays,
                                        )
                                    }
                                />
                                <Checkbox
                                    id="planning-variety"
                                    label="Prefer variety"
                                    checked={planningForm.data.prefer_variety}
                                    onChange={() =>
                                        planningForm.setData(
                                            'prefer_variety',
                                            !planningForm.data.prefer_variety,
                                        )
                                    }
                                />
                                <Checkbox
                                    id="planning-favorites"
                                    label="Lean on favorites"
                                    checked={planningForm.data.prefer_favorites}
                                    onChange={() =>
                                        planningForm.setData(
                                            'prefer_favorites',
                                            !planningForm.data.prefer_favorites,
                                        )
                                    }
                                />
                                <Checkbox
                                    id="planning-leftovers"
                                    label="Include a weekly leftover night"
                                    checked={planningForm.data.include_leftovers}
                                    onChange={() =>
                                        planningForm.setData(
                                            'include_leftovers',
                                            !planningForm.data.include_leftovers,
                                        )
                                    }
                                />
                            </div>

                            {planningForm.errors.version && (
                                <Alert tone="error">
                                    {planningForm.errors.version}
                                </Alert>
                            )}

                            <Button
                                type="submit"
                                disabled={planningForm.processing}
                            >
                                {planningForm.processing
                                    ? 'Saving…'
                                    : 'Save planning defaults'}
                            </Button>
                        </form>
                    </Card>

                    <Card>
                        <CardTitle>Excluded from suggestions</CardTitle>
                        <CardDescription>
                            Generation never suggests these. Exclusions are
                            respected, never relaxed automatically. They are
                            preferences, not allergy guarantees.
                        </CardDescription>

                        <form
                            onSubmit={saveExclusions}
                            className="mt-4 space-y-4"
                            noValidate
                        >
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <p className="text-sm font-medium text-ink">
                                        Ideas
                                    </p>
                                    {menuItemOptions.length === 0 ? (
                                        <p className="mt-1 text-sm text-muted">
                                            Nothing on the Menu yet.
                                        </p>
                                    ) : (
                                        <div className="mt-2 max-h-56 space-y-2 overflow-y-auto pr-1">
                                            {menuItemOptions.map((item) => (
                                                <Checkbox
                                                    key={item.id}
                                                    id={`exclude-item-${item.id}`}
                                                    label={`${item.name} (${item.category_label})`}
                                                    checked={exclusionForm.data.menu_item_ids.includes(
                                                        item.id,
                                                    )}
                                                    onChange={() =>
                                                        toggleExcluded(
                                                            'menu_item_ids',
                                                            item.id,
                                                        )
                                                    }
                                                />
                                            ))}
                                        </div>
                                    )}
                                </div>

                                <div>
                                    <p className="text-sm font-medium text-ink">
                                        Tags
                                    </p>
                                    {tagOptions.length === 0 ? (
                                        <p className="mt-1 text-sm text-muted">
                                            No tags defined yet.
                                        </p>
                                    ) : (
                                        <div className="mt-2 max-h-56 space-y-2 overflow-y-auto pr-1">
                                            {tagOptions.map((tag) => (
                                                <Checkbox
                                                    key={tag.id}
                                                    id={`exclude-tag-${tag.id}`}
                                                    label={tag.name}
                                                    checked={exclusionForm.data.tag_ids.includes(
                                                        tag.id,
                                                    )}
                                                    onChange={() =>
                                                        toggleExcluded(
                                                            'tag_ids',
                                                            tag.id,
                                                        )
                                                    }
                                                />
                                            ))}
                                        </div>
                                    )}
                                </div>
                            </div>

                            {exclusionForm.errors.version && (
                                <Alert tone="error">
                                    {exclusionForm.errors.version}
                                </Alert>
                            )}

                            <Button
                                type="submit"
                                disabled={exclusionForm.processing}
                            >
                                {exclusionForm.processing
                                    ? 'Saving…'
                                    : 'Save exclusions'}
                            </Button>
                        </form>
                    </Card>

                    <Card>
                        <div className="flex items-center justify-between gap-3">
                            <CardTitle>Members</CardTitle>
                            <Badge>{members.length}</Badge>
                        </div>
                        <CardDescription>
                            Everyone here can edit the shared Menu and plans.
                        </CardDescription>

                        <ul className="mt-4 divide-y divide-linen">
                            {members.map((member) => (
                                <li
                                    key={member.id}
                                    className="flex flex-wrap items-center gap-3 py-3 first:pt-0 last:pb-0"
                                >
                                    <Avatar name={member.name} />
                                    <div className="min-w-0 flex-1">
                                        <p className="flex flex-wrap items-center gap-1.5 text-sm font-medium text-ink">
                                            {member.name}
                                            {member.is_self && (
                                                <span className="text-muted">
                                                    (you)
                                                </span>
                                            )}
                                        </p>
                                        <p className="truncate text-sm text-muted">
                                            {member.email}
                                        </p>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        {member.role === 'owner' && (
                                            <Badge tone="mustard">Owner</Badge>
                                        )}
                                        {!member.is_verified && (
                                            <Badge tone="neutral">
                                                Unverified
                                            </Badge>
                                        )}
                                        {can_manage &&
                                            !member.is_self &&
                                            member.role !== 'owner' && (
                                                <Button
                                                    variant="tertiary"
                                                    size="sm"
                                                    onClick={() =>
                                                        setConfirmAction({
                                                            kind: 'remove',
                                                            member,
                                                        })
                                                    }
                                                    className="text-danger hover:bg-danger/10"
                                                >
                                                    <UserMinus
                                                        aria-hidden="true"
                                                        className="size-4"
                                                    />
                                                    Remove
                                                </Button>
                                            )}
                                    </div>
                                </li>
                            ))}
                        </ul>

                        {can_manage && (
                            <form
                                onSubmit={sendInvitation}
                                className="mt-5 border-t border-linen pt-5"
                                noValidate
                            >
                                <Field
                                    id="invite-email"
                                    label="Invite someone"
                                    error={inviteForm.errors.email}
                                    hint="They'll get a single-use link that expires in seven days."
                                >
                                    <div className="flex flex-col gap-2 sm:flex-row">
                                        <TextInput
                                            id="invite-email"
                                            type="email"
                                            name="email"
                                            autoComplete="off"
                                            placeholder="friend@example.com"
                                            value={inviteForm.data.email}
                                            error={inviteForm.errors.email}
                                            onChange={(event) =>
                                                inviteForm.setData(
                                                    'email',
                                                    event.target.value,
                                                )
                                            }
                                            className="sm:flex-1"
                                        />
                                        <Button
                                            type="submit"
                                            disabled={inviteForm.processing}
                                        >
                                            <UserPlus
                                                aria-hidden="true"
                                                className="size-4"
                                            />
                                            {inviteForm.processing
                                                ? 'Sending…'
                                                : 'Invite'}
                                        </Button>
                                    </div>
                                </Field>
                            </form>
                        )}
                    </Card>

                    <Card>
                        <div className="flex items-center justify-between gap-3">
                            <CardTitle>Danger zone</CardTitle>
                        </div>

                        {can_manage ? (
                            <>
                                <CardDescription>
                                    Deleting the Kitchen permanently removes its
                                    memberships and invitations. Every meal idea
                                    goes with it.
                                </CardDescription>
                                <Button
                                    variant="danger"
                                    className="mt-4"
                                    onClick={() =>
                                        setConfirmAction({ kind: 'delete' })
                                    }
                                >
                                    <Trash2
                                        aria-hidden="true"
                                        className="size-4"
                                    />
                                    Delete Kitchen
                                </Button>
                                <p className="mt-3 text-sm text-muted">
                                    Owners can't leave their own Kitchen. As the
                                    owner, you can delete it or keep it.
                                </p>
                            </>
                        ) : (
                            <>
                                <CardDescription>
                                    Leaving removes your access. You'll need a
                                    new invitation to come back.
                                </CardDescription>
                                <Button
                                    variant="secondary"
                                    className="mt-4"
                                    onClick={() =>
                                        setConfirmAction({ kind: 'leave' })
                                    }
                                >
                                    <DoorOpen
                                        aria-hidden="true"
                                        className="size-4"
                                    />
                                    Leave Kitchen
                                </Button>
                            </>
                        )}
                    </Card>
                </div>

                <div className="space-y-5">
                    {can_manage && (
                        <Card>
                            <div className="flex items-center justify-between gap-3">
                                <CardTitle>Pending invitations</CardTitle>
                                <Badge tone="primary">
                                    {invitations.length}
                                </Badge>
                            </div>
                            <CardDescription>
                                Single-use links waiting for a yes.
                            </CardDescription>

                            {invitationUrl && (
                                <Alert
                                    tone="info"
                                    title="Invitation link ready"
                                    className="mt-4"
                                >
                                    <p className="mb-2 text-muted">
                                        Mail is logged locally, so here's the
                                        link to share directly.
                                    </p>
                                    <div className="flex gap-2">
                                        <input
                                            readOnly
                                            value={invitationUrl}
                                            aria-label="Invitation link"
                                            className="min-w-0 flex-1 rounded-lg border border-control bg-surface px-2.5 py-2 text-xs text-ink"
                                            onFocus={(event) =>
                                                event.target.select()
                                            }
                                        />
                                        <Button
                                            variant="secondary"
                                            size="sm"
                                            onClick={copyInvitationUrl}
                                        >
                                            {copied ? (
                                                <Check
                                                    aria-hidden="true"
                                                    className="size-4"
                                                />
                                            ) : (
                                                <Copy
                                                    aria-hidden="true"
                                                    className="size-4"
                                                />
                                            )}
                                            {copied ? 'Copied' : 'Copy'}
                                        </Button>
                                    </div>
                                </Alert>
                            )}

                            {invitations.length === 0 ? (
                                <p className="mt-4 text-sm text-muted">
                                    No pending invitations. Suspiciously peaceful.
                                </p>
                            ) : (
                                <ul className="mt-4 divide-y divide-linen">
                                    {invitations.map((invitation) => (
                                        <li
                                            key={invitation.id}
                                            className="flex flex-wrap items-center gap-3 py-3 first:pt-0 last:pb-0"
                                        >
                                            <Mail
                                                aria-hidden="true"
                                                className="size-4 shrink-0 text-muted"
                                            />
                                            <div className="min-w-0 flex-1">
                                                <p className="truncate text-sm font-medium text-ink">
                                                    {invitation.email}
                                                </p>
                                                <p className="text-xs text-muted">
                                                    Expires{' '}
                                                    {dateFormatter.format(
                                                        new Date(
                                                            invitation.expires_at,
                                                        ),
                                                    )}
                                                </p>
                                            </div>
                                            <Button
                                                variant="tertiary"
                                                size="sm"
                                                className="text-danger hover:bg-danger/10"
                                                onClick={() =>
                                                    setConfirmAction({
                                                        kind: 'revoke',
                                                        invitation,
                                                    })
                                                }
                                            >
                                                Revoke
                                            </Button>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </Card>
                    )}

                    <Card>
                        <CardTitle>Your Kitchens</CardTitle>
                        <CardDescription>
                            You're a member of {households.length}{' '}
                            {households.length === 1 ? 'Kitchen' : 'Kitchens'}.
                        </CardDescription>
                        <ul className="mt-3 space-y-1.5">
                            {households.map((item) => (
                                <li
                                    key={item.id}
                                    className="flex items-center justify-between gap-2 rounded-lg bg-linen/30 px-3 py-2 text-sm"
                                >
                                    <span className="truncate font-medium text-ink">
                                        {item.name}
                                    </span>
                                    {item.id === household.id ? (
                                        <Badge tone="sage">Current</Badge>
                                    ) : (
                                        <Button
                                            variant="tertiary"
                                            size="sm"
                                            onClick={() =>
                                                router.post(
                                                    `/households/${item.id}/switch`,
                                                )
                                            }
                                        >
                                            Switch
                                        </Button>
                                    )}
                                </li>
                            ))}
                        </ul>
                    </Card>

                    <Card>
                        <CardTitle>Session</CardTitle>
                        <CardDescription>
                            Done for today? Sign out and let someone else pick.
                        </CardDescription>
                        <Button
                            variant="secondary"
                            className="mt-4 w-full"
                            onClick={() => router.post('/logout')}
                        >
                            Sign out
                        </Button>
                    </Card>
                </div>
            </div>

            <Dialog
                open={confirmAction !== null}
                onClose={closeConfirm}
                title={dialogCopy.title}
                description={dialogCopy.description}
                tone={
                    confirmAction?.kind === 'delete' ? 'danger' : 'default'
                }
                footer={
                    <>
                        <Button
                            variant="secondary"
                            onClick={closeConfirm}
                            disabled={working}
                        >
                            Cancel
                        </Button>
                        <Button
                            variant="danger"
                            onClick={runConfirm}
                            disabled={
                                working ||
                                (confirmAction?.kind === 'delete' &&
                                    !deleteConfirmed)
                            }
                        >
                            {working
                                ? 'Working…'
                                : confirmAction?.kind === 'delete'
                                  ? 'Delete Kitchen'
                                  : confirmAction?.kind === 'leave'
                                    ? 'Leave Kitchen'
                                    : confirmAction?.kind === 'remove'
                                      ? 'Remove member'
                                      : 'Revoke invitation'}
                        </Button>
                    </>
                }
            >
                {confirmAction?.kind === 'delete' && (
                    <Field
                        id="confirm-household-name"
                        label={`Type “${household.name}” to confirm`}
                        required
                    >
                        <TextInput
                            id="confirm-household-name"
                            value={confirmation}
                            autoComplete="off"
                            onChange={(event) =>
                                setConfirmation(event.target.value)
                            }
                        />
                    </Field>
                )}
            </Dialog>
        </AppLayout>
    );
}
