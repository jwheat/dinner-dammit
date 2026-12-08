<?php

namespace App\Enums;

enum MealPlanStatus: string
{
    case Planned = 'planned';
    case Eaten = 'eaten';
    case Skipped = 'skipped';

    public function label(): string
    {
        return match ($this) {
            self::Planned => 'Planned',
            self::Eaten => 'Eaten',
            self::Skipped => 'Skipped',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $status): string => $status->value, self::cases());
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $status): array => [
            'value' => $status->value,
            'label' => $status->label(),
        ], self::cases());
    }
}
