/**
 * Minimal JSON transport for endpoints that must stay read-only and return
 * data instead of an Inertia page. Laravel sets the XSRF-TOKEN cookie; the
 * value is mirrored into the X-XSRF-TOKEN header for the CSRF check.
 */
function csrfToken(): string {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);

    return match ? decodeURIComponent(match[1]) : '';
}

export class HttpError extends Error {
    status: number;

    constructor(message: string, status: number) {
        super(message);
        this.name = 'HttpError';
        this.status = status;
    }
}

export async function postJson<T>(
    url: string,
    body: unknown,
): Promise<T> {
    const response = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': csrfToken(),
        },
        body: JSON.stringify(body),
    });

    if (response.ok) {
        return (await response.json()) as T;
    }

    let message = 'That did not work. Try again.';

    try {
        const payload = (await response.json()) as {
            message?: string;
            errors?: Record<string, string[] | string>;
        };

        const firstError = payload.errors
            ? Object.values(payload.errors)[0]
            : undefined;

        if (Array.isArray(firstError) && firstError.length > 0) {
            message = firstError[0];
        } else if (typeof firstError === 'string') {
            message = firstError;
        } else if (payload.message) {
            message = payload.message;
        }
    } catch {
        // Keep the generic message; a non-JSON error body is not useful here.
    }

    throw new HttpError(message, response.status);
}
