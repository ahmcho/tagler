import { cva } from 'class-variance-authority';
import type { VariantProps } from 'class-variance-authority';
import type { ComponentProps } from 'react';
import { cn } from '@/utils/cn';

const tableRootStyles = cva(
    'min-w-full border-separate border-spacing-0 overflow-clip border-base-200 text-left',
    {
        variants: {
            fullBleed: {
                true: 'border-y [&_tr>*:first-child]:pl-6 [&_tr>*:last-child]:pr-6',
                false: 'rounded-lg border',
            },
        },
        defaultVariants: {
            fullBleed: false,
        },
    },
);

type TableRootProps = ComponentProps<'table'> &
    VariantProps<typeof tableRootStyles>;

export function TableRoot({ className, fullBleed, ...props }: TableRootProps) {
    return (
        <div className="overflow-x-auto">
            <table
                className={cn(tableRootStyles({ fullBleed }), className)}
                {...props}
            />
        </div>
    );
}

const tableHeaderStyles = cva(
    'text-title-50 [&_th]:border-b [&_th]:border-base-200 [&_th]:text-xs',
);

export function TableHeader({ className, ...props }: ComponentProps<'thead'>) {
    return <thead className={cn(tableHeaderStyles(), className)} {...props} />;
}

const tableBodyStyle = cva();

export function TableBody({ className, ...props }: ComponentProps<'tbody'>) {
    return <tbody className={cn(tableBodyStyle(), className)} {...props} />;
}

const tableHeadStyles = cva('px-5 py-3.5 font-medium');

export function TableHead({ className, ...props }: ComponentProps<'th'>) {
    return <th className={cn(tableHeadStyles(), className)} {...props} />;
}

const tableRowStyles = cva(
    'not-last:[&>*]:border-base-200 not-last:[&>td]:border-b not-last:[&>th]:border-b',
);

export function TableRow({ className, ...props }: ComponentProps<'tr'>) {
    return <tr className={cn(tableRowStyles(), className)} {...props} />;
}

const tableCellStyles = cva('px-5 py-3.5 font-medium text-text-100');

export function TableCell({ className, ...props }: ComponentProps<'td'>) {
    return <td className={cn(tableCellStyles(), className)} {...props} />;
}
