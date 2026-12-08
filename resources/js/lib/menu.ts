import type { MealTypeValue, Option } from '@/types';

export const ALL_MEAL_TYPES: MealTypeValue[] = [
    'breakfast',
    'brunch',
    'lunch',
    'dinner',
];

export function mealTypeLabel(options: Option[], value: string): string {
    return options.find((option) => option.value === value)?.label ?? value;
}

export function isAnytime(mealTypes: string[]): boolean {
    return ALL_MEAL_TYPES.every((type) => mealTypes.includes(type));
}

export function formatMinutes(minutes: number | null): string | null {
    return minutes === null ? null : `${minutes} min`;
}
