'use client';

import { TextArea as AriaTextArea } from 'react-aria-components';
import type { TextAreaProps } from 'react-aria-components';
import { inputStyles } from '@/components/tailgrids/core/input';
import { cn } from '@/utils/cn';

/** A multi-line `Input`. Use it inside `TextField`, which gives it the label, the value and the error state. */
export function TextArea({ className, ...props }: TextAreaProps) {
    return (
        <AriaTextArea
            className={cn(
                inputStyles({ state: 'default' }),
                'h-auto w-full resize-y py-2.5',
                className,
            )}
            {...props}
        />
    );
}
