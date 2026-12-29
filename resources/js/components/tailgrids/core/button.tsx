'use client';

import type { VariantProps } from 'class-variance-authority';
import { cva } from 'class-variance-authority';
import { Button as AriaButton } from 'react-aria-components';
import type { ButtonProps as AriaButtonProps } from 'react-aria-components';
import { cn } from '@/utils/cn';

export const buttonStyles = cva(
    'flex items-center justify-center gap-2 rounded-lg font-medium outline-primary-500 transition focus-visible:outline-2 focus-visible:outline-offset-2 disabled:pointer-events-none [&>svg]:text-current',
    {
        variants: {
            variant: {
                primary: '',
                danger: '',
                success: '',
                ghost: '',
            },
            appearance: {
                fill: '',
                outline: '',
            },
            iconOnly: {
                true: '',
                false: '',
            },
            size: {
                xs: 'text-xs [&>svg]:size-5',
                sm: 'text-sm [&>svg]:size-5',
                md: '[&>svg]:size-6',
                lg: '[&>svg]:size-6',
            },
        },
        compoundVariants: [
            {
                variant: ['primary', 'danger', 'success'],
                appearance: 'fill',
                className:
                    'text-white-100 disabled:bg-button-disabled-background disabled:text-button-disabled-text',
            },
            {
                variant: ['primary', 'danger', 'success'],
                appearance: 'outline',
                // Disabled styles
                className:
                    'border disabled:border-button-outline-disabled-border disabled:bg-button-outline-disabled-background disabled:text-button-outline-disabled-text',
            },
            {
                variant: 'primary',
                appearance: 'fill',
                className:
                    'bg-button-primary-background text-button-primary-text hover:bg-button-primary-hover-background',
            },
            {
                variant: 'primary',
                appearance: 'outline',
                className:
                    'border-button-outline-border bg-button-outline-background text-button-outline-text hover:bg-button-outline-hover-background hover:text-button-outline-hover-text',
            },
            {
                variant: 'danger',
                appearance: 'fill',
                className:
                    'bg-button-error-background text-button-error-text hover:bg-button-error-hover-background',
            },
            {
                variant: 'danger',
                appearance: 'outline',
                className:
                    'border-button-error-outline-border bg-button-error-outline-background text-button-error-outline-text hover:bg-button-error-outline-hover-background hover:text-button-error-outline-hover-text',
            },
            {
                variant: 'success',
                appearance: 'fill',
                className:
                    'bg-button-success-background text-button-success-text hover:bg-button-success-hover-background',
            },
            {
                variant: 'success',
                appearance: 'outline',
                className:
                    'border-button-success-outline-border bg-button-success-outline-background text-button-success-outline-text hover:bg-button-success-outline-hover-background',
            },
            {
                variant: 'ghost',
                className:
                    'text-button-ghost-text hover:bg-button-ghost-hover-background hover:text-button-ghost-hover-text',
            },
            {
                iconOnly: true,
                size: 'xs',
                className: 'size-8',
            },
            {
                iconOnly: true,
                size: 'sm',
                className: 'size-10',
            },
            {
                iconOnly: false,
                size: 'xs',
                className: 'min-h-8 px-3 py-1',
            },
            {
                iconOnly: false,
                size: 'sm',
                className: 'min-h-10 px-3.5 py-2',
            },
            {
                iconOnly: true,
                size: 'md',
                className: 'size-11',
            },
            {
                iconOnly: false,
                size: 'md',
                className: 'min-h-11 px-4 py-2',
            },
            {
                iconOnly: true,
                size: 'lg',
                className: 'size-12',
            },
            {
                iconOnly: false,
                size: 'lg',
                className: 'min-h-12 px-5 py-2',
            },
        ],
        defaultVariants: {
            variant: 'primary',
            appearance: 'fill',
            iconOnly: false,
            size: 'sm',
        },
    },
);

export interface ButtonProps
    extends
        Omit<AriaButtonProps, 'isDisabled' | 'isPending'>,
        VariantProps<typeof buttonStyles> {
    disabled?: boolean;
    pending?: boolean;
    readOnly?: boolean;
}

export function Button({
    variant,
    appearance,
    iconOnly,
    size,
    children,
    className,
    disabled,
    pending,
    ...props
}: ButtonProps) {
    return (
        <AriaButton
            className={cn(
                buttonStyles({
                    variant,
                    appearance,
                    iconOnly,
                    size,
                }),
                className,
            )}
            isDisabled={disabled}
            isPending={pending}
            {...props}
        >
            {children}
        </AriaButton>
    );
}
