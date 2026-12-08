import { forwardRef } from 'react';
import type { ButtonHTMLAttributes, ComponentProps } from 'react';
import { Link } from '@inertiajs/react';
import { cn } from '@/lib/cn';

type Variant = 'primary' | 'secondary' | 'tertiary' | 'danger';
type Size = 'sm' | 'md' | 'lg';

const base =
    'inline-flex items-center justify-center gap-2 rounded-[10px] font-medium transition-colors duration-150 disabled:cursor-not-allowed disabled:opacity-60';

const variants: Record<Variant, string> = {
    primary: 'bg-primary text-on-primary hover:bg-primary-strong',
    secondary:
        'border border-control bg-surface text-ink hover:border-ink/50 hover:bg-linen/40',
    tertiary: 'text-primary hover:bg-primary/10',
    danger: 'bg-danger text-white hover:bg-danger-strong',
};

const sizes: Record<Size, string> = {
    sm: 'min-h-9 px-3 text-sm max-md:min-h-11',
    md: 'min-h-11 px-4 text-sm',
    lg: 'min-h-12 px-5 text-base',
};

export function buttonStyles(
    variant: Variant = 'primary',
    size: Size = 'md',
    className?: string,
): string {
    return cn(base, variants[variant], sizes[size], className);
}

export type ButtonProps = ButtonHTMLAttributes<HTMLButtonElement> & {
    variant?: Variant;
    size?: Size;
};

export const Button = forwardRef<HTMLButtonElement, ButtonProps>(
    (
        { variant = 'primary', size = 'md', className, type = 'button', ...props },
        ref,
    ) => (
        <button
            ref={ref}
            type={type}
            className={buttonStyles(variant, size, className)}
            {...props}
        />
    ),
);

Button.displayName = 'Button';

export type LinkButtonProps = Omit<
    ComponentProps<typeof Link>,
    'variant' | 'size'
> & {
    variant?: Variant;
    size?: Size;
};

export function LinkButton({
    variant = 'primary',
    size = 'md',
    className,
    ...props
}: LinkButtonProps) {
    return (
        <Link
            className={buttonStyles(variant, size, className as string | undefined)}
            {...props}
        />
    );
}
