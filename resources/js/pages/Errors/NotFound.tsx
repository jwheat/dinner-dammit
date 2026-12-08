import { Head, Link } from '@inertiajs/react';
import { CookingPot } from 'lucide-react';
import { Wordmark } from '@/components/Wordmark';
import { LinkButton } from '@/components/ui/Button';

export default function NotFound() {
    return (
        <div className="flex min-h-dvh flex-col bg-background">
            <Head title="Not found" />

            <header className="px-4 py-6 sm:px-6">
                <Link href="/" aria-label="What the Hell's for Dinner? — home">
                    <Wordmark />
                </Link>
            </header>

            <main className="flex flex-1 items-center justify-center px-4 pb-16 sm:px-6">
                <div className="w-full max-w-md rounded-2xl border border-linen bg-surface p-8 text-center shadow-soft">
                    <span className="mx-auto mb-4 flex size-12 items-center justify-center rounded-full bg-linen text-muted">
                        <CookingPot
                            aria-hidden="true"
                            className="size-6"
                            strokeWidth={1.6}
                        />
                    </span>
                    <p className="text-xs font-semibold tracking-[0.16em] text-muted uppercase">
                        404
                    </p>
                    <h1 className="mt-2 text-2xl text-ink">
                        Whatever you're looking for isn't in the fridge either.
                    </h1>
                    <p className="mt-2 text-sm leading-relaxed text-muted">
                        The page moved, never existed, or was eaten. Let's get
                        you back to something useful.
                    </p>
                    <LinkButton href="/today" className="mt-6">
                        Back to Today
                    </LinkButton>
                </div>
            </main>
        </div>
    );
}
