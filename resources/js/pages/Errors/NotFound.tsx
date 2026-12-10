import { Head, Link } from '@inertiajs/react';
import { Wordmark } from '@/components/Wordmark';
import { LinkButton } from '@/components/ui/Button';

/**
 * In-app 404. Rendered by the exception handler in bootstrap/app.php, so it is
 * what a signed-in user sees for an unknown URL.
 *
 * The illustration is duplicated from resources/views/errors/404.blade.php on
 * purpose: that copy has to render without JavaScript or compiled assets (a 500
 * can break the build), this copy is the polished in-app version. Keep the two
 * in step.
 */
function EmptyFridgeArt() {
    return (
        <svg
            viewBox="0 0 200 160"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
            aria-hidden="true"
            className="mx-auto h-auto w-full max-w-60"
        >
            <rect
                x="40"
                y="20"
                width="72"
                height="118"
                rx="10"
                fill="#FFFFFF"
                stroke="#29372E"
                strokeWidth="2.4"
            />
            <path d="M40 60h72" stroke="#29372E" strokeWidth="2.4" />
            <path
                d="M48 90h56"
                stroke="#9B9589"
                strokeWidth="2"
                strokeLinecap="round"
            />
            <path
                d="M48 114h56"
                stroke="#9B9589"
                strokeWidth="2"
                strokeLinecap="round"
            />
            <circle
                cx="76"
                cy="85"
                r="4.5"
                fill="#788B70"
                stroke="#3C4F35"
                strokeWidth="1.6"
            />
            <path
                d="M118 28 L152 40 L152 126 L118 138 Z"
                fill="#E8DFD0"
                stroke="#29372E"
                strokeWidth="2.4"
                strokeLinejoin="round"
            />
            <path
                d="M138 68v16"
                stroke="#29372E"
                strokeWidth="5"
                strokeLinecap="round"
            />
            <path
                d="M159 62c3 6 3 44 0 50"
                stroke="#B85C42"
                strokeWidth="2"
                strokeLinecap="round"
                strokeDasharray="2 7"
            />
        </svg>
    );
}

export default function NotFound() {
    return (
        <div className="flex min-h-dvh flex-col bg-background">
            <Head title="Not found" />

            <header className="px-4 py-6 sm:px-6">
                <Link href="/" aria-label="Dinner, Dammit — home">
                    <Wordmark />
                </Link>
            </header>

            <main className="flex flex-1 items-center justify-center px-4 pb-16 sm:px-6">
                <div className="w-full max-w-md rounded-2xl border border-linen bg-surface p-8 text-center shadow-soft">
                    <EmptyFridgeArt />
                    <p className="mt-4 text-xs font-semibold tracking-[0.16em] text-muted uppercase">
                        404 · Not found
                    </p>
                    <h1 className="mt-2 text-2xl text-ink">
                        Whatever you're looking for isn't in the fridge either.
                    </h1>
                    <p className="mt-2 text-sm leading-relaxed text-muted">
                        The page moved, never existed, or was eaten. Nothing is
                        broken — the link is just hungry.
                    </p>
                    <div className="mt-6 flex flex-wrap justify-center gap-2.5">
                        <LinkButton href="/today">Back to Today</LinkButton>
                        <button
                            type="button"
                            onClick={() => history.back()}
                            className="inline-flex min-h-11 items-center justify-center rounded-lg border border-control px-4 text-sm font-semibold text-ink transition-colors hover:bg-linen"
                        >
                            Go back
                        </button>
                    </div>
                </div>
            </main>
        </div>
    );
}
