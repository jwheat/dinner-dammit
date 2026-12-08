<?php

namespace App\Support;

use DateTimeZone;

/**
 * Resolves and validates household IANA timezone identifiers.
 *
 * Households store a local calendar timezone; timestamps remain UTC.
 */
final class Timezone
{
    public static function fallback(): string
    {
        $timezone = config('household.fallback_timezone', 'UTC');

        return is_string($timezone) && self::isValid($timezone)
            ? $timezone
            : 'UTC';
    }

    public static function isValid(?string $timezone): bool
    {
        if ($timezone === null || $timezone === '') {
            return false;
        }

        return in_array($timezone, DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true);
    }

    /**
     * Resolve a browser-supplied timezone, falling back when it is missing or invalid.
     */
    public static function resolve(?string $timezone): string
    {
        return self::isValid($timezone) ? $timezone : self::fallback();
    }
}
