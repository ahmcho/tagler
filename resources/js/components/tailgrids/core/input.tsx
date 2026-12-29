'use client';

import { cva } from 'class-variance-authority';
import type { VariantProps } from 'class-variance-authority';
import type { Ref } from 'react';
import { Input as AriaInput } from 'react-aria-components';
import type { InputProps as AriaInputProps } from 'react-aria-components';
import { cn } from '@/utils/cn';

export const inputStyles = cva(
    'peer h-10 max-w-full rounded-lg border bg-input-background px-4 text-sm text-title-50 outline-none placeholder:text-input-placeholder-text focus:ring-4 disabled:cursor-not-allowed disabled:border-base-200 disabled:text-input-disabled-text disabled:placeholder:text-input-disabled-text data-invalid:border-input-error-focus-border data-invalid:ring-input-error-focus-border/20',
    {
        variants: {
            state: {
                default:
                    'border-base-300 focus:border-input-primary-focus-border focus:ring-input-primary-focus-border/20 data-invalid:border-input-error-focus-border data-invalid:focus:ring-input-error-focus-border/20',
                error: 'border-input-error-focus-border focus:ring-input-error-focus-border/20',
                success:
                    'border-input-success-focus-border focus:ring-input-success-focus-border/20',
            },
        },
    },
);

export interface InputProps
    extends AriaInputProps, VariantProps<typeof inputStyles> {
    ref?: Ref<HTMLInputElement>;
}

export function Input({
    state = 'default',
    className,
    ...inputProps
}: InputProps) {
    return (
        <AriaInput
            className={cn(inputStyles({ state }), className)}
            {...inputProps}
        />
    );
}
