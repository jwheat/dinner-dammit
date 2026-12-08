import { forwardRef } from 'react';
import type {
    InputHTMLAttributes,
    ReactNode,
    SelectHTMLAttributes,
    TextareaHTMLAttributes,
} from 'react';
import { cn } from '@/lib/cn';

export const controlStyles =
    'block w-full rounded-[10px] border border-control bg-surface px-3 py-2.5 text-base text-ink placeholder:text-muted/60 transition-colors focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/25 disabled:cursor-not-allowed disabled:opacity-60';

type FieldProps = {
    id: string;
    label: string;
    error?: string;
    hint?: string;
    required?: boolean;
    children: ReactNode;
    className?: string;
};

export function Field({
    id,
    label,
    error,
    hint,
    required,
    children,
    className,
}: FieldProps) {
    return (
        <div className={cn('space-y-1.5', className)}>
            <label htmlFor={id} className="block text-sm font-medium text-ink">
                {label}
                {required && (
                    <span className="ml-1 text-danger" aria-hidden="true">
                        *
                    </span>
                )}
            </label>
            {children}
            {hint && !error && (
                <p id={`${id}-hint`} className="text-sm text-muted">
                    {hint}
                </p>
            )}
            {error && (
                <p
                    id={`${id}-error`}
                    role="alert"
                    className="text-sm font-medium text-danger"
                >
                    {error}
                </p>
            )}
        </div>
    );
}

function describedBy(
    id: string,
    error?: string,
    hint?: string,
): string | undefined {
    if (error) {
        return `${id}-error`;
    }

    if (hint) {
        return `${id}-hint`;
    }

    return undefined;
}

export const TextInput = forwardRef<
    HTMLInputElement,
    InputHTMLAttributes<HTMLInputElement> & {
        id: string;
        error?: string;
        hint?: string;
    }
>(({ id, error, hint, className, ...props }, ref) => (
    <input
        ref={ref}
        id={id}
        aria-invalid={error ? true : undefined}
        aria-describedby={describedBy(id, error, hint)}
        className={cn(controlStyles, error && 'border-danger', className)}
        {...props}
    />
));

TextInput.displayName = 'TextInput';

export const Select = forwardRef<
    HTMLSelectElement,
    SelectHTMLAttributes<HTMLSelectElement> & {
        id: string;
        error?: string;
        hint?: string;
    }
>(({ id, error, hint, className, children, ...props }, ref) => (
    <select
        ref={ref}
        id={id}
        aria-invalid={error ? true : undefined}
        aria-describedby={describedBy(id, error, hint)}
        className={cn(controlStyles, 'pr-9', error && 'border-danger', className)}
        {...props}
    >
        {children}
    </select>
));

Select.displayName = 'Select';

export const Textarea = forwardRef<
    HTMLTextAreaElement,
    TextareaHTMLAttributes<HTMLTextAreaElement> & {
        id: string;
        error?: string;
        hint?: string;
    }
>(({ id, error, hint, className, ...props }, ref) => (
    <textarea
        ref={ref}
        id={id}
        aria-invalid={error ? true : undefined}
        aria-describedby={describedBy(id, error, hint)}
        className={cn(controlStyles, 'min-h-24', error && 'border-danger', className)}
        {...props}
    />
));

Textarea.displayName = 'Textarea';

export const Checkbox = forwardRef<
    HTMLInputElement,
    InputHTMLAttributes<HTMLInputElement> & { label: string }
>(({ id, label, className, ...props }, ref) => (
    <div className="flex items-center gap-2.5">
        <input
            ref={ref}
            id={id}
            type="checkbox"
            className={cn(
                'size-4 shrink-0 rounded border-control text-primary accent-primary focus:ring-primary',
                className,
            )}
            {...props}
        />
        <label htmlFor={id} className="text-sm text-ink">
            {label}
        </label>
    </div>
));

Checkbox.displayName = 'Checkbox';
