import type { ComponentProps } from 'react';
import { cn } from '@/utils/cn';

/** The one surface: border, radius, padding and the gap between its parts. A `<form>` child keeps the same gap. */
export function Card({ children, className }: ComponentProps<'div'>) {
    return (
        <div
            className={cn(
                'flex w-full min-w-0 flex-col gap-6 rounded-2xl border border-base-200 bg-card-background-50 p-6 [&>form]:contents',
                className,
            )}
        >
            {children}
        </div>
    );
}

export function CardHeader({ children, className }: ComponentProps<'div'>) {
    return <div className={cn('relative w-full', className)}>{children}</div>;
}

export function CardTitle({ children, className }: ComponentProps<'div'>) {
    return (
        <div
            className={cn(
                'text-lg leading-7 font-semibold text-title-50',
                className,
            )}
        >
            {children}
        </div>
    );
}

export function CardDescription({
    children,
    className,
}: ComponentProps<'div'>) {
    return (
        <div className={cn('mt-1 text-sm text-text-100', className)}>
            {children}
        </div>
    );
}

export function CardAction({ children, className }: ComponentProps<'div'>) {
    return (
        <div className={cn('absolute top-0 right-0 text-text-50', className)}>
            {children}
        </div>
    );
}

export function CardContent({ children, className }: ComponentProps<'div'>) {
    return (
        <div className={cn('text-text-100 empty:hidden', className)}>
            {children}
        </div>
    );
}

export function CardFooter({ children, className }: ComponentProps<'div'>) {
    return (
        <div className={cn('flex flex-wrap justify-end gap-2', className)}>
            {children}
        </div>
    );
}
