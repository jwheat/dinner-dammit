import type { ReactNode } from 'react';
import { Head, Link } from '@inertiajs/react';
import { FlashMessages } from '@/components/FlashMessages';
import { Wordmark } from '@/components/Wordmark';

export function AuthLayout({
    title,
    children,
    wide = false,
}: {
    title: string;
    children: ReactNode;
    wide?: boolean;
}) {
    return (
        <div className="flex min-h-dvh flex-col bg-background">
            <Head title={title} />

            <header className="px-4 py-6 sm:px-6">
                <Link
                    href="/"
                    aria-label="What the Hell's for Dinner? — home"
                    className="inline-flex"
                >
                    <Wordmark />
                </Link>
            </header>

            <main className="flex flex-1 items-start justify-center px-4 pb-16 sm:items-center sm:px-6">
                <div
                    className={
                        wide
                            ? 'w-full max-w-2xl'
                            : 'w-full max-w-md'
                    }
                >
                    <FlashMessages />
                    <div className="rounded-2xl border border-linen bg-surface p-6 shadow-soft sm:p-8">
                        {children}
                    </div>
                    <p className="mt-6 text-center text-sm text-muted">
                        Dinner. Figured out.
                    </p>
                </div>
            </main>
        </div>
    );
}
