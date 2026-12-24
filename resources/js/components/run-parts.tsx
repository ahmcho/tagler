import { Check, Circle, X } from 'lucide-react';
import type { ReactNode } from 'react';
import {
    Alert,
    AlertContent,
    AlertDescription,
    AlertTitle,
} from '@/components/tailgrids/core/alert';
import type { AlertStatus } from '@/components/tailgrids/core/alert';
import { Progress } from '@/components/tailgrids/core/progress';
import { Spinner } from '@/components/tailgrids/core/spinner';

/** A message about a background run. */
export function RunAlert({
    status,
    title,
    children,
}: {
    status: AlertStatus;
    title: string;
    children?: ReactNode;
}) {
    return (
        <Alert status={status}>
            <AlertContent>
                <AlertTitle>{title}</AlertTitle>
                {children && <AlertDescription>{children}</AlertDescription>}
            </AlertContent>
        </Alert>
    );
}

function StepIcon({
    state,
}: {
    state: 'done' | 'active' | 'stopped' | 'open';
}) {
    if (state === 'active') {
        return <Spinner className="size-4" />;
    }

    if (state === 'done') {
        return <Check className="size-4 text-success-500" />;
    }

    return state === 'stopped' ? (
        <X className="size-4 text-error-500" />
    ) : (
        <Circle className="size-4 opacity-50" />
    );
}

export type RunStepsStatus = 'active' | 'done' | 'stopped';

/** The live steps of a background run, with a bar for the steps that count records. */
export function RunSteps<Step extends string>({
    steps,
    active,
    status,
    current,
    total,
    countLabel,
}: {
    steps: { value: Step; label: string }[];
    /** Null while the run waits for the queue. */
    active: Step | null;
    status: RunStepsStatus;
    current: number;
    total: number;
    countLabel: string;
}) {
    const activeIndex = steps.findIndex(({ value }) => value === active);

    const stateOf = (index: number) => {
        if (index < activeIndex || status === 'done') {
            return 'done';
        }

        return index > activeIndex ? 'open' : status;
    };

    return (
        <ol className="space-y-3" aria-live="polite">
            {steps.map(({ value, label }, index) => {
                const state = stateOf(index);

                return (
                    <li
                        key={value}
                        aria-current={state === 'active' ? 'step' : undefined}
                    >
                        <span className="flex items-center gap-3 text-text-50">
                            <StepIcon state={state} />
                            {label}
                        </span>
                        {state === 'active' && total > 0 && (
                            <span className="mt-2 flex items-center gap-3 pl-7">
                                <Progress
                                    progress={Math.round(
                                        (current / total) * 100,
                                    )}
                                    className="max-w-none flex-1"
                                />
                                <span className="shrink-0 tabular-nums">
                                    {countLabel}
                                </span>
                            </span>
                        )}
                    </li>
                );
            })}
        </ol>
    );
}

/** Label and value pairs. A row can have a line of details under its value. */
export function SummaryList({
    rows,
}: {
    rows: { label: string; value: string | number; detail?: string }[];
}) {
    return (
        <dl className="divide-y divide-base-100">
            {rows.map(({ label, value, detail }) => (
                <div key={label} className="flex justify-between gap-4 py-2">
                    <dt>{label}</dt>
                    <dd className="text-right">
                        <span className="font-medium text-title-50">
                            {value}
                        </span>
                        {detail && <span className="block">{detail}</span>}
                    </dd>
                </div>
            ))}
        </dl>
    );
}
