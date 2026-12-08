import type { ReactNode } from 'react';
import { cn } from '@/lib/cn';

export function PageHeader({
    eyebrow,
    title,
    description,
    actions,
    className,
}: {
    eyebrow?: string;
    title: string;
    description?: string;
    actions?: ReactNode;
    className?: string;
}) {
    return (
        <div
            className={cn(
                'flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between',
                className,
            )}
        >
            <div className="max-w-2xl">
                {eyebrow && (
                    <p className="text-xs font-semibold tracking-[0.16em] text-muted uppercase">
                        {eyebrow}
                    </p>
                )}
                <h1 className="mt-1.5 text-3xl text-ink sm:text-4xl">{title}</h1>
                {description && (
                    <p className="mt-2 text-base leading-relaxed text-muted">
                        {description}
                    </p>
                )}
            </div>
            {actions && (
                <div className="flex flex-wrap items-center gap-2">{actions}</div>
            )}
        </div>
    );
}
