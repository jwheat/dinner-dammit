import { cn } from '@/lib/cn';

export function Avatar({
    name,
    className,
}: {
    name: string;
    className?: string;
}) {
    const initials = name
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0]?.toUpperCase() ?? '')
        .join('');

    return (
        <span
            aria-hidden="true"
            className={cn(
                'flex size-9 shrink-0 items-center justify-center rounded-full bg-linen font-serif text-sm font-semibold text-ink',
                className,
            )}
        >
            {initials || '?'}
        </span>
    );
}
