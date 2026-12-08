export function shiftDays(date: string, delta: number): string {
    const parsed = new Date(`${date}T00:00:00`);

    parsed.setDate(parsed.getDate() + delta);

    const month = String(parsed.getMonth() + 1).padStart(2, '0');
    const day = String(parsed.getDate()).padStart(2, '0');

    return `${parsed.getFullYear()}-${month}-${day}`;
}

export function formatDay(date: string): string {
    const parsed = new Date(`${date}T00:00:00`);

    return parsed.toLocaleDateString(undefined, {
        weekday: 'long',
        month: 'short',
        day: 'numeric',
    });
}
