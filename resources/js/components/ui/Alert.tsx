import type { ReactNode } from 'react';
import { AlertCircle, CheckCircle2, Info, TriangleAlert } from 'lucide-react';
import { cn } from '@/lib/cn';

type Tone = 'success' | 'error' | 'info' | 'warning';

const tones: Record<Tone, { classes: string; Icon: typeof Info }> = {
    success: {
        classes: 'border-sage/40 bg-sage/10 text-ink',
        Icon: CheckCircle2,
    },
    error: {
        classes: 'border-danger/30 bg-danger/10 text-danger',
        Icon: AlertCircle,
    },
    info: {
        classes: 'border-linen bg-linen/45 text-ink',
        Icon: Info,
    },
    warning: {
        classes: 'border-mustard/60 bg-mustard/20 text-ink',
        Icon: TriangleAlert,
    },
};

export function Alert({
    tone = 'info',
    title,
    children,
    className,
    live = false,
}: {
    tone?: Tone;
    title?: string;
    children: ReactNode;
    className?: string;
    live?: boolean;
}) {
    const { classes, Icon } = tones[tone];

    return (
        <div
            role={live ? (tone === 'error' ? 'alert' : 'status') : undefined}
            className={cn(
                'flex items-start gap-3 rounded-xl border p-3.5 text-sm leading-relaxed',
                classes,
                className,
            )}
        >
            <Icon aria-hidden="true" className="mt-0.5 size-4 shrink-0" />
            <div className="space-y-1">
                {title && <p className="font-semibold">{title}</p>}
                <div>{children}</div>
            </div>
        </div>
    );
}
