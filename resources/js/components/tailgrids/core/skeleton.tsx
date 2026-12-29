import type { ComponentProps } from 'react';
import { cn } from '@/utils/cn';

export function Skeleton({ className, ...props }: ComponentProps<'div'>) {
    return (
        <div
            className={cn(
                'h-3 animate-pulse rounded-full bg-background-soft-200',
                className,
            )}
            {...props}
        />
    );
}
