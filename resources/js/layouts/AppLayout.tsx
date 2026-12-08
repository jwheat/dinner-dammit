import { useEffect, useState } from 'react';
import type { ReactNode } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    BookOpen,
    CalendarDays,
    ChefHat,
    ChevronDown,
    History,
    LogOut,
    Sun,
} from 'lucide-react';
import { Avatar } from '@/components/Avatar';
import { FlashMessages } from '@/components/FlashMessages';
import { Wordmark } from '@/components/Wordmark';
import { cn } from '@/lib/cn';
import type { SharedProps } from '@/types';

const navigation = [
    { href: '/today', label: 'Today', icon: Sun },
    { href: '/planner', label: 'Planner', icon: CalendarDays },
    { href: '/menu', label: 'Menu', icon: BookOpen },
    { href: '/history', label: 'History', icon: History },
    { href: '/kitchen', label: 'Kitchen', icon: ChefHat },
] as const;

function isActive(url: string, href: string): boolean {
    return url === href || url.startsWith(`${href}?`);
}

function HouseholdSwitcher({ compact = false }: { compact?: boolean }) {
    const { currentHousehold, households } = usePage<SharedProps>().props;
    const [value, setValue] = useState(
        currentHousehold ? String(currentHousehold.id) : '',
    );

    useEffect(() => {
        if (currentHousehold) {
            setValue(String(currentHousehold.id));
        }
    }, [currentHousehold]);

    if (!currentHousehold) {
        return null;
    }

    if (households.length <= 1) {
        return compact ? null : (
            <span className="hidden max-w-40 truncate text-sm font-medium text-muted sm:block">
                {currentHousehold.name}
            </span>
        );
    }

    return (
        <div className="relative hidden items-center sm:flex">
            <label htmlFor="household-switcher" className="sr-only">
                Current Kitchen
            </label>
            <select
                id="household-switcher"
                value={value}
                onChange={(event) => {
                    const id = event.target.value;
                    setValue(id);
                    router.post(
                        `/households/${id}/switch`,
                        {},
                        { preserveScroll: true },
                    );
                }}
                className={cn(
                    'appearance-none rounded-[10px] border border-control bg-surface py-2 pr-8 pl-3 text-sm font-medium text-ink focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/25',
                    compact ? 'max-w-36' : 'max-w-48',
                )}
            >
                {households.map((household) => (
                    <option key={household.id} value={household.id}>
                        {household.name}
                    </option>
                ))}
            </select>
            <ChevronDown
                aria-hidden="true"
                className="pointer-events-none absolute right-2.5 size-4 text-muted"
            />
        </div>
    );
}

export function AppLayout({
    title,
    children,
}: {
    title: string;
    children: ReactNode;
}) {
    const { url, props } = usePage<SharedProps>();
    const user = props.auth.user;

    return (
        <div className="min-h-dvh bg-background">
            <Head title={title} />

            <a
                href="#main"
                className="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-lg focus:bg-surface focus:px-4 focus:py-2 focus:font-medium focus:text-ink focus:shadow-lifted"
            >
                Skip to content
            </a>

            <header className="sticky top-0 z-30 border-b border-linen bg-background/95 backdrop-blur">
                <div className="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
                    <Link
                        href="/today"
                        aria-label="What the Hell's for Dinner? — Today"
                        className="shrink-0"
                    >
                        <Wordmark compact />
                    </Link>

                    <nav
                        aria-label="Primary"
                        className="hidden items-center gap-1 lg:flex"
                    >
                        {navigation.map((item) => {
                            const active = isActive(url, item.href);

                            return (
                                <Link
                                    key={item.href}
                                    href={item.href}
                                    aria-current={active ? 'page' : undefined}
                                    className={cn(
                                        'rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                                        active
                                            ? 'bg-linen/70 text-ink'
                                            : 'text-muted hover:bg-linen/40 hover:text-ink',
                                    )}
                                >
                                    {item.label}
                                </Link>
                            );
                        })}
                    </nav>

                    <div className="flex items-center gap-2">
                        <HouseholdSwitcher />
                        {user && (
                            <>
                                <Link
                                    href="/kitchen"
                                    className="flex items-center gap-2 rounded-full focus-visible:outline-2 focus-visible:outline-offset-2"
                                    aria-label="Open your Kitchen settings"
                                >
                                    <Avatar name={user.name} />
                                </Link>
                                <Link
                                    href="/logout"
                                    method="post"
                                    as="button"
                                    aria-label="Sign out"
                                    className="hidden size-9 items-center justify-center rounded-full text-muted transition-colors hover:bg-linen/60 hover:text-ink sm:flex"
                                >
                                    <LogOut
                                        aria-hidden="true"
                                        className="size-4"
                                    />
                                </Link>
                            </>
                        )}
                    </div>
                </div>
            </header>

            <main
                id="main"
                className="mx-auto w-full max-w-6xl px-4 pt-6 pb-28 sm:px-6 lg:pb-12"
            >
                <FlashMessages />
                {children}
            </main>

            <nav
                aria-label="Primary"
                className="fixed inset-x-0 bottom-0 z-30 border-t border-linen bg-surface/95 pb-[env(safe-area-inset-bottom)] backdrop-blur lg:hidden"
            >
                <div className="grid grid-cols-5">
                    {navigation.map((item) => {
                        const active = isActive(url, item.href);
                        const Icon = item.icon;

                        return (
                            <Link
                                key={item.href}
                                href={item.href}
                                aria-current={active ? 'page' : undefined}
                                className={cn(
                                    'flex min-h-14 flex-col items-center justify-center gap-1 text-[11px] font-medium transition-colors',
                                    active
                                        ? 'text-primary'
                                        : 'text-muted hover:text-ink',
                                )}
                            >
                                <Icon
                                    aria-hidden="true"
                                    className="size-5"
                                    strokeWidth={active ? 2.2 : 1.8}
                                />
                                {item.label}
                            </Link>
                        );
                    })}
                </div>
            </nav>
        </div>
    );
}
