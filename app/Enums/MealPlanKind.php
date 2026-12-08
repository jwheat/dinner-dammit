<?php

namespace App\Enums;

enum MealPlanKind: string
{
    case Home = 'home';
    case Leftovers = 'leftovers';
    case EatingOut = 'eating_out';
    case NoMeal = 'no_meal';

    public function label(): string
    {
        return match ($this) {
            self::Home => 'Home meal',
            self::Leftovers => 'Leftovers',
            self::EatingOut => 'Eating out',
            self::NoMeal => 'No meal',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $kind): string => $kind->value, self::cases());
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $kind): array => [
            'value' => $kind->value,
            'label' => $kind->label(),
        ], self::cases());
    }
}
