import { useEffect, useId, useRef } from 'react';
import type { ReactNode } from 'react';
import { cn } from '@/lib/cn';

export function Dialog({
    open,
    onClose,
    title,
    description,
    children,
    footer,
    tone = 'default',
}: {
    open: boolean;
    onClose: () => void;
    title: string;
    description?: string;
    children?: ReactNode;
    footer?: ReactNode;
    tone?: 'default' | 'danger';
}) {
    const ref = useRef<HTMLDialogElement>(null);
    const titleId = useId();
    const descriptionId = useId();

    useEffect(() => {
        const dialog = ref.current;

        if (!dialog) {
            return;
        }

        if (open && !dialog.open) {
            dialog.showModal();
        }

        if (!open && dialog.open) {
            dialog.close();
        }
    }, [open]);

    return (
        <dialog
            ref={ref}
            aria-labelledby={titleId}
            aria-describedby={description ? descriptionId : undefined}
            onCancel={(event) => {
                event.preventDefault();
                onClose();
            }}
            onClose={onClose}
            onClick={(event) => {
                if (event.target === ref.current) {
                    onClose();
                }
            }}
            className={cn(
                'm-auto w-[calc(100%-2rem)] max-w-md rounded-2xl border border-linen bg-surface p-0 text-ink shadow-lifted',
            )}
        >
            <div className="p-6">
                <h2
                    id={titleId}
                    className={cn(
                        'text-xl',
                        tone === 'danger' ? 'text-danger' : 'text-ink',
                    )}
                >
                    {title}
                </h2>
                {description && (
                    <p
                        id={descriptionId}
                        className="mt-2 text-sm leading-relaxed text-muted"
                    >
                        {description}
                    </p>
                )}
                {children && <div className="mt-4">{children}</div>}
            </div>
            {footer && (
                <div className="flex flex-col-reverse gap-2 border-t border-linen bg-background/60 px-6 py-4 sm:flex-row sm:justify-end">
                    {footer}
                </div>
            )}
        </dialog>
    );
}
