import type { FormEvent } from 'react';
import { useId } from 'react';
import { router, useForm } from '@inertiajs/react';
import { Check } from 'lucide-react';
import { Alert } from '@/components/ui/Alert';
import { Button } from '@/components/ui/Button';
import { Dialog } from '@/components/ui/Dialog';
import {
    Checkbox,
    Field,
    Select,
    TextInput,
    Textarea,
} from '@/components/ui/Field';
import { ALL_MEAL_TYPES, isAnytime, mealTypeLabel } from '@/lib/menu';
import type {
    MealTypeValue,
    MenuCategoryValue,
    MenuItemSummary,
    Option,
} from '@/types';

type EditorData = {
    name: string;
    description: string;
    category: MenuCategoryValue;
    meal_types: MealTypeValue[];
    estimated_minutes: string;
    is_favorite: boolean;
    tags: string;
    version: number;
    allow_duplicate: boolean;
    duplicate?: string;
};

export function MenuItemFormDialog({
    item,
    categoryOptions,
    mealTypeOptions,
    onClose,
}: {
    item: MenuItemSummary | null;
    categoryOptions: Option[];
    mealTypeOptions: Option[];
    onClose: () => void;
}) {
    const formId = useId();

    const form = useForm<EditorData>({
        name: item?.name ?? '',
        description: item?.description ?? '',
        category: item?.category ?? 'main',
        meal_types: item?.meal_types.length ? item.meal_types : ['dinner'],
        estimated_minutes: item?.estimated_minutes
            ? String(item.estimated_minutes)
            : '',
        is_favorite: item?.is_favorite ?? false,
        tags: item?.tags.map((tag) => tag.name).join(', ') ?? '',
        version: item?.version ?? 1,
        allow_duplicate: false,
    });

    function send(allowDuplicate: boolean) {
        form.transform((data) => ({ ...data, allow_duplicate: allowDuplicate }));

        const options = {
            preserveScroll: true,
            onSuccess: () => onClose(),
            onFinish: () => form.transform((data) => data),
        };

        if (item) {
            form.patch(`/menu/${item.id}`, options);
        } else {
            form.post('/menu', options);
        }
    }

    function submit(event: FormEvent) {
        event.preventDefault();
        send(false);
    }

    function toggleMealType(mealType: MealTypeValue) {
        if (form.data.meal_types.includes(mealType)) {
            form.setData(
                'meal_types',
                form.data.meal_types.filter((value) => value !== mealType),
            );

            return;
        }

        form.setData('meal_types', [...form.data.meal_types, mealType]);
    }

    function toggleAnytime() {
        form.setData(
            'meal_types',
            isAnytime(form.data.meal_types) ? ['dinner'] : [...ALL_MEAL_TYPES],
        );
    }

    return (
        <Dialog
            open
            onClose={onClose}
            title={item ? 'Edit this idea' : 'Add an idea'}
            description={
                item
                    ? 'Only a name is required. Everything else is a helpful extra.'
                    : 'A name is enough. Add details later if the mood strikes.'
            }
            footer={
                <>
                    <Button variant="secondary" onClick={onClose}>
                        Cancel
                    </Button>
                    <Button
                        type="submit"
                        form={formId}
                        disabled={form.processing}
                    >
                        <Check aria-hidden="true" className="size-4" />
                        {form.processing
                            ? 'Saving…'
                            : item
                              ? 'Save idea'
                              : 'Add to Menu'}
                    </Button>
                </>
            }
        >
            <form id={formId} onSubmit={submit} className="space-y-4" noValidate>
                <Field
                    id={`${formId}-name`}
                    label="Name"
                    error={form.errors.name}
                    required
                >
                    <TextInput
                        id={`${formId}-name`}
                        value={form.data.name}
                        error={form.errors.name}
                        placeholder="Sheet-pan chicken, leftover night, emergency pasta"
                        onChange={(event) =>
                            form.setData('name', event.target.value)
                        }
                    />
                </Field>

                <Field
                    id={`${formId}-description`}
                    label="Description"
                    error={form.errors.description}
                    hint="Optional. One useful sentence beats a full recipe."
                >
                    <Textarea
                        id={`${formId}-description`}
                        value={form.data.description}
                        error={form.errors.description}
                        onChange={(event) =>
                            form.setData('description', event.target.value)
                        }
                    />
                </Field>

                <div className="grid gap-4 sm:grid-cols-2">
                    <Field
                        id={`${formId}-category`}
                        label="Category"
                        error={form.errors.category}
                        required
                    >
                        <Select
                            id={`${formId}-category`}
                            value={form.data.category}
                            error={form.errors.category}
                            onChange={(event) =>
                                form.setData(
                                    'category',
                                    event.target.value as MenuCategoryValue,
                                )
                            }
                        >
                            {categoryOptions.map((option) => (
                                <option key={option.value} value={option.value}>
                                    {option.label}
                                </option>
                            ))}
                        </Select>
                    </Field>

                    <Field
                        id={`${formId}-minutes`}
                        label="Estimated time"
                        error={form.errors.estimated_minutes}
                        hint="Minutes, if you know them."
                    >
                        <TextInput
                            id={`${formId}-minutes`}
                            type="number"
                            inputMode="numeric"
                            min={1}
                            max={600}
                            value={form.data.estimated_minutes}
                            error={form.errors.estimated_minutes}
                            onChange={(event) =>
                                form.setData(
                                    'estimated_minutes',
                                    event.target.value,
                                )
                            }
                        />
                    </Field>
                </div>

                <div className="space-y-2">
                    <p className="text-sm font-medium text-ink">
                        Meal types
                        <span className="ml-1 text-danger" aria-hidden="true">
                            *
                        </span>
                    </p>
                    <div className="grid grid-cols-2 gap-2">
                        {mealTypeOptions.map((option) => {
                            const value = option.value as MealTypeValue;
                            const checked =
                                form.data.meal_types.includes(value);

                            return (
                                <Checkbox
                                    key={value}
                                    id={`${formId}-meal-${value}`}
                                    label={option.label}
                                    checked={checked}
                                    disabled={
                                        checked &&
                                        form.data.meal_types.length === 1
                                    }
                                    onChange={() => toggleMealType(value)}
                                />
                            );
                        })}
                        <Checkbox
                            id={`${formId}-meal-anytime`}
                            label="Anytime"
                            checked={isAnytime(form.data.meal_types)}
                            onChange={toggleAnytime}
                        />
                    </div>
                    <p className="text-sm text-muted">
                        At least one. Anytime means all four meals —{' '}
                        {ALL_MEAL_TYPES.map((type) =>
                            mealTypeLabel(mealTypeOptions, type).toLowerCase(),
                        ).join(', ')}
                        .
                    </p>
                    {form.errors.meal_types && (
                        <p
                            role="alert"
                            className="text-sm font-medium text-danger"
                        >
                            {form.errors.meal_types}
                        </p>
                    )}
                </div>

                <Field
                    id={`${formId}-tags`}
                    label="Tags"
                    error={form.errors.tags}
                    hint="Comma separated, up to eight. Labels, not allergy guarantees."
                >
                    <TextInput
                        id={`${formId}-tags`}
                        value={form.data.tags}
                        error={form.errors.tags}
                        placeholder="quick, vegetarian, sheet pan"
                        onChange={(event) =>
                            form.setData('tags', event.target.value)
                        }
                    />
                </Field>

                <Checkbox
                    id={`${formId}-favorite`}
                    label="Keep this one close (favorite)"
                    checked={form.data.is_favorite}
                    onChange={(event) =>
                        form.setData('is_favorite', event.target.checked)
                    }
                />

                {form.errors.duplicate && (
                    <Alert tone="warning" title="Looks familiar">
                        <p>{form.errors.duplicate}</p>
                        <Button
                            variant="secondary"
                            size="sm"
                            className="mt-2"
                            onClick={() => send(true)}
                            disabled={form.processing}
                        >
                            Save it anyway
                        </Button>
                    </Alert>
                )}

                {form.errors.version && (
                    <Alert tone="error" title="This idea changed elsewhere">
                        <p>{form.errors.version}</p>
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
            </form>
        </Dialog>
    );
}
