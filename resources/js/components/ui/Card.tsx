import type { ReactNode } from 'react';
import { cn } from '@/lib/cn';

export function Card({
    children,
    className,
    as: Tag = 'section',
}: {
    children: ReactNode;
    className?: string;
    as?: 'section' | 'div' | 'article' | 'aside';
}) {
    return (
        <Tag
            className={cn(
                'rounded-2xl border border-linen bg-surface p-5 shadow-soft sm:p-6',
                className,
            )}
        >
            {children}
        </Tag>
    );
}

export function CardTitle({
    children,
    className,
    as: Tag = 'h2',
}: {
    children: ReactNode;
    className?: string;
    as?: 'h2' | 'h3';
}) {
    return (
        <Tag className={cn('text-xl text-ink', className)}>{children}</Tag>
    );
}

export function CardDescription({
    children,
    className,
}: {
    children: ReactNode;
    className?: string;
}) {
    return (
        <p className={cn('mt-2 text-sm leading-relaxed text-muted', className)}>
            {children}
        </p>
    );
}
