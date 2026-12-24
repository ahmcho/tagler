import { Check, X } from 'lucide-react';
import { cn } from '@/utils/cn';

type StepState = 'done' | 'active' | 'stopped' | 'open';

type Props = {
    /** The accessible name of the list. */
    label: string;
    steps: string[];
    /** The index of the current step. */
    current: number;
    /** The state of the current step. The steps before it are done, and the steps after it are open. */
    status?: Exclude<StepState, 'open'>;
};

const CIRCLE_STYLES: Record<StepState, string> = {
    done: 'border-primary-500 bg-primary-500 text-primary-text',
    active: 'border-primary-500 bg-primary-500 text-primary-text ring-4 ring-primary-500/20',
    stopped: 'border-error-500 bg-error-500 text-white',
    open: 'border-base-200 text-text-100',
};

/** The steps of a wizard in one row. It only shows the progress: the wizard has its own buttons to move. */
export function StepIndicator({
    label,
    steps,
    current,
    status = 'active',
}: Props) {
    const stateOf = (index: number): StepState => {
        if (index === current) {
            return status;
        }

        return index < current ? 'done' : 'open';
    };

    return (
        <ol aria-label={label} className="flex">
            {steps.map((step, index) => {
                const state = stateOf(index);

                return (
                    <li
                        key={step}
                        aria-current={index === current ? 'step' : undefined}
                        className="relative flex min-w-0 flex-1 flex-col items-center gap-2"
                    >
                        {index > 0 && (
                            <span
                                aria-hidden
                                className={cn(
                                    'absolute top-4 right-[calc(50%+1.5rem)] left-[calc(-50%+1.5rem)] border-t-2',
                                    index <= current
                                        ? 'border-primary-500'
                                        : 'border-base-200',
                                )}
                            />
                        )}
                        <span
                            aria-hidden
                            className={cn(
                                'flex size-8 items-center justify-center rounded-full border text-sm font-medium tabular-nums',
                                CIRCLE_STYLES[state],
                            )}
                        >
                            {state === 'done' && <Check className="size-4" />}
                            {state === 'stopped' && <X className="size-4" />}
                            {(state === 'active' || state === 'open') &&
                                index + 1}
                        </span>
                        <span
                            className={cn(
                                'text-center text-xs max-sm:sr-only',
                                index === current
                                    ? 'font-medium text-title-50'
                                    : 'text-text-100',
                            )}
                        >
                            {step}
                        </span>
                    </li>
                );
            })}
        </ol>
    );
}
