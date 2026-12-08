<?php

namespace App\Enums;

enum MealType: string
{
    case Breakfast = 'breakfast';
    case Brunch = 'brunch';
    case Lunch = 'lunch';
    case Dinner = 'dinner';

    public function label(): string
    {
        return match ($this) {
            self::Breakfast => 'Breakfast',
            self::Brunch => 'Brunch',
            self::Lunch => 'Lunch',
            self::Dinner => 'Dinner',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $type): string => $type->value, self::cases());
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $type): array => [
            'value' => $type->value,
            'label' => $type->label(),
        ], self::cases());
    }
}
