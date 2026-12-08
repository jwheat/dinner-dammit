import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import { cn } from '@/lib/cn';

export function EmptyState({
    icon: Icon,
    title,
    description,
    action,
    className,
}: {
    icon?: LucideIcon;
    title: string;
    description?: string;
    action?: ReactNode;
    className?: string;
}) {
    return (
        <div
            className={cn(
                'flex flex-col items-center rounded-2xl border border-dashed border-border/70 bg-surface/60 px-6 py-10 text-center',
                className,
            )}
        >
            {Icon && (
                <span className="mb-4 flex size-12 items-center justify-center rounded-full bg-linen text-muted">
                    <Icon aria-hidden="true" className="size-6" strokeWidth={1.6} />
                </span>
            )}
            <h2 className="text-xl text-ink">{title}</h2>
            {description && (
                <p className="mt-2 max-w-sm text-sm leading-relaxed text-muted">
                    {description}
                </p>
            )}
            {action && <div className="mt-5">{action}</div>}
        </div>
    );
}
