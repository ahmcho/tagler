import { Download } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent, ReactNode } from 'react';
import { RunAlert, SummaryList } from '@/components/run-parts';
import { StepIndicator } from '@/components/step-indicator';
import { Badge } from '@/components/tailgrids/core/badge';
import { Button } from '@/components/tailgrids/core/button';
import { Checkbox } from '@/components/tailgrids/core/checkbox';
import {
    Dialog,
    DialogBody,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/tailgrids/core/dialog';
import { useTranslations } from '@/hooks/use-translations';
import {
    AnalysisSummary,
    ConnectionFields,
    ImportSteps,
    SourceChoice,
} from '@/modules/blog/components/blog-import-parts';
import {
    isRunning,
    useBlogImport,
} from '@/modules/blog/components/use-blog-import';
import type {
    BlogAnalysis,
    BlogImportError,
    BlogImportRun,
    BlogImportSettings,
} from '@/modules/blog/components/use-blog-import';
import { BlogImportKindEnum, BlogImportStatusEnum } from '@/types/generated';

const STEPS = [
    'source',
    'connection',
    'analysis',
    'warning',
    'import',
] as const;

type Step = (typeof STEPS)[number];

/** Only the steps that show a run can be done or stopped. A completed analysis still waits for the user. */
const indicatorStatus = (step: Step, run: BlogImportRun | null) => {
    if (!run || isRunning(run) || (step !== 'analysis' && step !== 'import')) {
        return 'active';
    }

    if (run.status !== BlogImportStatusEnum.Completed) {
        return 'stopped';
    }

    return step === 'import' ? 'done' : 'active';
};

type ContentProps = {
    watchedRunId: string | null;
    onWatch: (runId: string | null) => void;
    onClose: () => void;
};

function DeleteWarning({
    analysis,
    confirmed,
    onConfirm,
}: {
    analysis: BlogAnalysis;
    confirmed: boolean;
    onConfirm: (confirmed: boolean) => void;
}) {
    const t = useTranslations();

    return (
        <div className="space-y-4">
            <RunAlert status="error" title={t('posts.import.warning_title')}>
                {t('posts.import.warning_description')}
            </RunAlert>
            <SummaryList
                rows={(['posts', 'categories', 'tags', 'series'] as const).map(
                    (key) => ({
                        label: t(`posts.import.${key}`),
                        value: analysis.deletes[key],
                    }),
                )}
            />
            <p>
                {t('posts.import.warning_series')}{' '}
                {analysis.tags === 0 && t('posts.import.warning_tags')}
            </p>
            <label className="flex cursor-pointer items-center gap-3 text-text-50">
                <Checkbox
                    checked={confirmed}
                    onChange={(event) => onConfirm(event.target.checked)}
                />
                {t('posts.import.confirm')}
            </label>
        </div>
    );
}

/** The end of a run: finished, cancelled or failed. */
function RunResult({ run }: { run: BlogImportRun }) {
    const t = useTranslations();

    if (run.status === BlogImportStatusEnum.Cancelled) {
        return (
            <RunAlert status="warning" title={t('posts.import.cancelled')} />
        );
    }

    if (run.status === BlogImportStatusEnum.Failed) {
        return (
            <RunAlert status="error" title={t('posts.import.failed_title')}>
                {t(`posts.import.errors.${run.error}`)}{' '}
                {t('posts.import.nothing_changed')}
            </RunAlert>
        );
    }

    if (run.kind === BlogImportKindEnum.Analysis) {
        return run.summary && <AnalysisSummary analysis={run.summary} />;
    }

    return (
        run.summary && (
            <div className="space-y-4">
                <RunAlert
                    status="success"
                    title={t('posts.import.done_title')}
                />
                <SummaryList
                    rows={(
                        ['posts', 'categories', 'tags', 'images'] as const
                    ).map((key) => ({
                        label: t(`posts.import.${key}`),
                        value: run.summary?.[key] ?? 0,
                    }))}
                />
                {run.summary.missing_images > 0 && (
                    <p>
                        {t('posts.import.missing_images', {
                            count: run.summary.missing_images,
                        })}
                    </p>
                )}
                {run.summary.skipped_count > 0 && (
                    <p>
                        {t('posts.import.skipped', {
                            count: run.summary.skipped_count,
                        })}
                    </p>
                )}
            </div>
        )
    );
}

/** Mounted while the dialog is open, so the password is gone when it closes. */
function BlogImportContent({ watchedRunId, onWatch, onClose }: ContentProps) {
    const t = useTranslations();
    const { form, run, isLoaded, startRun, testConnection, cancelRun } =
        useBlogImport(watchedRunId);
    const [chosenStep, setChosenStep] = useState<Step | null>(null);
    const [testResult, setTestResult] = useState<true | BlogImportError | null>(
        null,
    );
    const [error, setError] = useState<BlogImportError | null>(null);
    const [cancelledRunId, setCancelledRunId] = useState<string | null>(null);

    // A run that was active before the dialog opened decides the step until the user moves on.
    const runStep: Step =
        run?.kind === BlogImportKindEnum.Import ? 'import' : 'analysis';
    const step = chosenStep ?? (run ? runStep : 'source');
    const running = isRunning(run);
    const isCancelling = running && cancelledRunId === run?.id;
    const analysis =
        run?.kind === BlogImportKindEnum.Analysis &&
        run.status === BlogImportStatusEnum.Completed
            ? run.summary
            : null;

    const change = (changes: Partial<BlogImportSettings>) => {
        form.setData({ ...form.data, ...changes });
        form.clearErrors(
            ...(Object.keys(changes) as (keyof BlogImportSettings)[]),
        );
        setTestResult(null);
        setError(null);
    };

    const goTo = (next: Step) => {
        setError(null);
        setChosenStep(next);
    };

    const start = async (kind: BlogImportKindEnum) => {
        setError(null);
        const result = await startRun(kind);

        if (result === true) {
            setChosenStep(
                kind === BlogImportKindEnum.Import ? 'import' : 'analysis',
            );
        } else if (result === null) {
            // After a page reload the connection data is gone, and the fields say so.
            setChosenStep('connection');
        } else {
            setError(result);
        }
    };

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (form.processing) {
            return;
        }

        if (step === 'source') {
            goTo('connection');
        } else if (step === 'connection') {
            void start(BlogImportKindEnum.Analysis);
        } else if (step === 'analysis' && analysis) {
            form.setData('confirmed', false);
            goTo('warning');
        } else if (step === 'warning' && form.data.confirmed) {
            void start(BlogImportKindEnum.Import);
        }
    };

    const stop = async () => {
        if (!run) {
            return;
        }

        setCancelledRunId(run.id);

        if (!(await cancelRun())) {
            setCancelledRunId(null);
            setError('request');
        }
    };

    const close = () => {
        onWatch(running && run ? run.id : null);
        onClose();
    };

    // The keys stop React from turning Back into the submit button during a click, which would submit the form.
    const back = (to: Step) => (
        <Button
            key="back"
            appearance="outline"
            disabled={form.processing}
            onPress={() => goTo(to)}
        >
            {t('posts.import.back')}
        </Button>
    );
    const next = (label: string, isDisabled = false) => (
        <Button
            key="next"
            type="submit"
            disabled={isDisabled || form.processing}
        >
            {t(`posts.import.${label}`)}
        </Button>
    );

    const runBody = run && (
        <div className="space-y-4">
            {(running || run.status !== BlogImportStatusEnum.Completed) && (
                <ImportSteps run={run} />
            )}
            {running ? (
                run.kind === BlogImportKindEnum.Import && (
                    <p>{t('posts.import.can_close')}</p>
                )
            ) : (
                <RunResult run={run} />
            )}
        </div>
    );
    const cancelButton = (
        <Button
            key="cancel"
            appearance="outline"
            disabled={isCancelling}
            onPress={() => void stop()}
        >
            {isCancelling ? t('posts.import.cancelling') : t('common.cancel')}
        </Button>
    );

    const views: Record<Step, { body: ReactNode; footer: ReactNode }> = {
        source: {
            body: <SourceChoice data={form.data} onChange={change} />,
            footer: next('next', !isLoaded),
        },
        connection: {
            body: (
                <div className="space-y-4">
                    <ConnectionFields
                        data={form.data}
                        errors={form.errors}
                        onChange={change}
                    />
                    <div className="flex flex-wrap items-center gap-3">
                        <Button
                            appearance="outline"
                            disabled={form.processing}
                            onPress={() =>
                                void testConnection().then(setTestResult)
                            }
                        >
                            {t('posts.import.test')}
                        </Button>
                        <span role="status">
                            {testResult !== null && (
                                <Badge
                                    size="md"
                                    color={
                                        testResult === true
                                            ? 'success'
                                            : 'error'
                                    }
                                >
                                    {testResult === true
                                        ? t('posts.import.test_ok')
                                        : t('posts.import.test_failed')}
                                </Badge>
                            )}
                        </span>
                    </div>
                    {testResult !== null && testResult !== true && (
                        <p className="text-error-500">
                            {t(`posts.import.errors.${testResult}`)}
                        </p>
                    )}
                </div>
            ),
            footer: (
                <>
                    {back('source')}
                    {next('analyze')}
                </>
            ),
        },
        analysis: {
            body: runBody,
            footer: running ? (
                cancelButton
            ) : (
                <>
                    {back('connection')}
                    {analysis && next('next')}
                </>
            ),
        },
        warning: {
            body: analysis && (
                <DeleteWarning
                    analysis={analysis}
                    confirmed={form.data.confirmed}
                    onConfirm={(confirmed) =>
                        form.setData('confirmed', confirmed)
                    }
                />
            ),
            footer: (
                <>
                    {back('analysis')}
                    <Button
                        type="submit"
                        variant="danger"
                        disabled={!form.data.confirmed || form.processing}
                    >
                        {t('posts.import.start')}
                    </Button>
                </>
            ),
        },
        import: {
            body: runBody,
            footer: running ? (
                cancelButton
            ) : (
                <>
                    {run?.status !== BlogImportStatusEnum.Completed &&
                        back('connection')}
                    <Button onPress={close}>{t('common.close')}</Button>
                </>
            ),
        },
    };

    return (
        <Dialog
            isOpen
            onOpenChange={(isOpen) => !isOpen && close()}
            className="max-h-[calc(100dvh-2rem)] max-w-[560px] overflow-y-auto"
        >
            <form noValidate onSubmit={submit}>
                <DialogHeader>
                    <DialogTitle>{t('posts.import.title')}</DialogTitle>
                    <DialogDescription>
                        {t('posts.import.step_of', {
                            current: STEPS.indexOf(step) + 1,
                            total: STEPS.length,
                            name: t(`posts.import.step_names.${step}`),
                        })}
                    </DialogDescription>
                </DialogHeader>
                <div className="pt-6 pb-2">
                    <StepIndicator
                        label={t('posts.import.title')}
                        steps={STEPS.map((name) =>
                            t(`posts.import.step_names.${name}`),
                        )}
                        current={STEPS.indexOf(step)}
                        status={indicatorStatus(step, run)}
                    />
                </div>
                <DialogBody>
                    {views[step].body}
                    {error && (
                        <p role="alert" className="mt-4 text-error-500">
                            {t(`posts.import.errors.${error}`)}
                        </p>
                    )}
                </DialogBody>
                <DialogFooter>{views[step].footer}</DialogFooter>
            </form>
        </Dialog>
    );
}

/** The Import button of the post list, with its dialog. */
export function BlogImportButton() {
    const t = useTranslations();
    const [isOpen, setIsOpen] = useState(false);
    const [watchedRunId, setWatchedRunId] = useState<string | null>(null);

    return (
        <>
            <Button appearance="outline" onPress={() => setIsOpen(true)}>
                <Download className="size-4" />
                {t('posts.import.button')}
            </Button>
            {isOpen && (
                <BlogImportContent
                    watchedRunId={watchedRunId}
                    onWatch={setWatchedRunId}
                    onClose={() => setIsOpen(false)}
                />
            )}
        </>
    );
}
