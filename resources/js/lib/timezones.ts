/**
 * Browser-side IANA timezone helpers.
 *
 * The server remains the source of truth: it validates every submitted value
 * and falls back to the configured default when detection fails.
 */

export function detectTimezone(): string | null {
    try {
        return Intl.DateTimeFormat().resolvedOptions().timeZone || null;
    } catch {
        return null;
    }
}

export function listTimezones(): string[] {
    const supportedValuesOf = (
        Intl as unknown as {
            supportedValuesOf?: (key: string) => string[];
        }
    ).supportedValuesOf;

    const zones = supportedValuesOf ? supportedValuesOf('timeZone') : [];
    const detected = detectTimezone();
    const merged = new Set<string>(['UTC', ...zones]);

    if (detected) {
        merged.add(detected);
    }

    return Array.from(merged).sort((a, b) => a.localeCompare(b));
}

export function timezoneLabel(timezone: string): string {
    return timezone.replace(/_/g, ' ');
}
