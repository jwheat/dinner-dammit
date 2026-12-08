import { UtensilsCrossed } from 'lucide-react';
import { cn } from '@/lib/cn';

export function Wordmark({
    compact = false,
    className,
}: {
    compact?: boolean;
    className?: string;
}) {
    return (
        <span className={cn('flex items-center gap-2.5', className)}>
            <span
                aria-hidden="true"
                className="flex size-9 shrink-0 items-center justify-center rounded-[10px] bg-primary text-on-primary"
            >
                <UtensilsCrossed className="size-5" strokeWidth={1.8} />
            </span>
            <span className="flex flex-col leading-none">
                <span
                    className={cn(
                        'font-serif font-semibold tracking-tight text-ink',
                        compact ? 'text-sm sm:text-lg' : 'text-lg sm:text-xl',
                    )}
                >
                    What the Hell's for Dinner?
                </span>
                {!compact && (
                    <span className="mt-1 text-xs font-medium tracking-[0.14em] text-muted uppercase">
                        Dinner. Figured out.
                    </span>
                )}
            </span>
        </span>
    );
}
