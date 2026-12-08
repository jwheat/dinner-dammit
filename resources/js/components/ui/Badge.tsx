import type { ReactNode } from 'react';
import { cn } from '@/lib/cn';

type Tone = 'neutral' | 'primary' | 'sage' | 'mustard' | 'danger';

const tones: Record<Tone, string> = {
    neutral: 'border-linen bg-linen/50 text-ink',
    primary: 'border-primary/20 bg-primary/10 text-primary',
    sage: 'border-sage/30 bg-sage/15 text-sage-deep',
    mustard: 'border-mustard/50 bg-mustard/25 text-ink',
    danger: 'border-danger/25 bg-danger/10 text-danger',
};

export function Badge({
    children,
    tone = 'neutral',
    className,
}: {
    children: ReactNode;
    tone?: Tone;
    className?: string;
}) {
    return (
        <span
            className={cn(
                'inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-medium',
                tones[tone],
                className,
            )}
        >
            {children}
        </span>
    );
}
