<?php

namespace App\Enums;

enum MenuItemCategory: string
{
    case Main = 'main';
    case Side = 'side';
    case Dessert = 'dessert';
    case Appetizer = 'appetizer';
    case Soup = 'soup';
    case Salad = 'salad';
    case Complete = 'complete';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Main => 'Main',
            self::Side => 'Side',
            self::Dessert => 'Dessert',
            self::Appetizer => 'Appetizer',
            self::Soup => 'Soup',
            self::Salad => 'Salad',
            self::Complete => 'Complete meal',
            self::Other => 'Other',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $category): string => $category->value, self::cases());
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $category): array => [
            'value' => $category->value,
            'label' => $category->label(),
        ], self::cases());
    }
}
