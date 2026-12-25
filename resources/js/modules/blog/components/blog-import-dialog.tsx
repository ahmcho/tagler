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
    DropDump,
    DumpPanel,
} from '@/modules/blog/components/blog-import-dump';
import {
    AnalysisSummary,
    ConnectionFields,
    ImportSteps,
    MethodChoice,
    SiteUrlField,
    SourceChoice,
} from '@/modules/blog/components/blog-import-parts';
import type { BlogImportMethod } from '@/modules/blog/components/blog-import-parts';
import { useBlogDump } from '@/modules/blog/components/use-blog-dump';
import {
    defaultPrefix,
    isRunning,
    useBlogImport,
} from '@/modules/blog/components/use-blog-import';
import type {
    BlogAnalysis,
    BlogImportError,
    BlogImportRun,
    BlogImportSettings,
} from '@/modules/blog/components/use-blog-import';
import {
    BlogImportDriverEnum,
    BlogImportKindEnum,
    BlogImportStatusEnum,
} from '@/types/generated';

type Step =
    | 'source'
    | 'method'
    | BlogImportMethod
    | 'analysis'
    | 'warning'
    | 'import';

const stepsOf = (method: BlogImportMethod): Step[] => [
    'source',
    'method',
    method,
    'analysis',
    'warning',
    'import',
];

const STEP_OF_KIND: Record<BlogImportKindEnum, Step> = {
    [BlogImportKindEnum.Dump]: 'dump',
    [BlogImportKindEnum.Analysis]: 'analysis',
    [BlogImportKindEnum.Import]: 'import',
};

/** Only the step of the run can be done or stopped. A completed load or analysis still waits for the user. */
const indicatorStatus = (step: Step, run: BlogImportRun | null) => {
    if (!run || isRunning(run) || step !== STEP_OF_KIND[run.kind]) {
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
function RunResult({
    run,
    onDrop,
}: {
    run: BlogImportRun;
    onDrop: () => Promise<BlogImportError | null>;
}) {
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
                {run.summary.dump_id != null && <DropDump onDrop={onDrop} />}
            </div>
        )
    );
}

/** Mounted while the dialog is open, so the password is gone when it closes. */
function BlogImportContent({ watchedRunId, onWatch, onClose }: ContentProps) {
    const t = useTranslations();
    const {
        form,
        run,
        setRun,
        isLoaded,
        startRun,
        testConnection,
        cancelRun,
        dropDump,
    } = useBlogImport(watchedRunId);
    const [method, setMethod] = useState<BlogImportMethod>('dump');
    const [chosenStep, setChosenStep] = useState<Step | null>(null);
    const [testResult, setTestResult] = useState<true | BlogImportError | null>(
        null,
    );
    const [error, setError] = useState<BlogImportError | null>(null);
    const [cancelledRunId, setCancelledRunId] = useState<string | null>(null);

    // A run that was active before the dialog opened decides the step until the user moves on.
    const step = chosenStep ?? (run ? STEP_OF_KIND[run.kind] : 'source');
    const steps = stepsOf(method);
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

    // The dump path fills the same data as the connection fields, so the next steps are the same.
    const dump = useBlogDump(
        form.data.source,
        run,
        setRun,
        ({ driver, host, port, database, username, password, prefix }) =>
            change({
                driver,
                host,
                port,
                database,
                username,
                password,
                prefix,
            }),
    );

    const goTo = (next: Step) => {
        setError(null);
        setChosenStep(next);

        if (next === 'dump') {
            void dump.read();
        }
    };

    const chooseMethod = (next: BlogImportMethod) => {
        setMethod(next);
        // The data of a dump must not stay in the connection fields.
        change({
            driver: BlogImportDriverEnum.MySql,
            host: '',
            port: '',
            database: '',
            username: '',
            password: '',
            prefix: defaultPrefix(form.data.source),
        });
    };

    const start = async (kind: BlogImportKindEnum) => {
        setError(null);
        const result = await startRun(kind);

        if (result === true) {
            setChosenStep(STEP_OF_KIND[kind]);
        } else if (result === null) {
            // After a page reload the connection data is gone, and the fields say so.
            goTo(method);
        } else {
            setError(result);
        }
    };

    const isDumpRun = run?.kind === BlogImportKindEnum.Dump;
    const canUseDump =
        Boolean(dump.info?.dump) &&
        !dump.info?.error &&
        !dump.uploading &&
        !(isDumpRun && running);

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (form.processing) {
            return;
        }

        if (step === 'source') {
            goTo('method');
        } else if (step === 'method') {
            goTo(method);
        } else if (step === 'connection' || (step === 'dump' && canUseDump)) {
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
                run.kind !== BlogImportKindEnum.Analysis && (
                    <p>
                        {t(
                            isDumpRun
                                ? 'posts.import.dump.can_close'
                                : 'posts.import.can_close',
                        )}
                    </p>
                )
            ) : (
                <RunResult run={run} onDrop={dropDump} />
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
        method: {
            body: <MethodChoice method={method} onChange={chooseMethod} />,
            footer: (
                <>
                    {back('source')}
                    {next('next')}
                </>
            ),
        },
        dump: {
            body: (
                <div className="space-y-6">
                    {isDumpRun &&
                        !dump.uploading &&
                        run.status !== BlogImportStatusEnum.Completed &&
                        runBody}
                    {!(isDumpRun && running) && <DumpPanel state={dump} />}
                    {canUseDump && (
                        <SiteUrlField
                            data={form.data}
                            errors={form.errors}
                            onChange={change}
                        />
                    )}
                </div>
            ),
            footer: dump.uploading ? (
                <Button
                    key="stop"
                    appearance="outline"
                    onPress={dump.stopUpload}
                >
                    {t('common.cancel')}
                </Button>
            ) : isDumpRun && running ? (
                cancelButton
            ) : (
                <>
                    {back('method')}
                    {next('next', !canUseDump)}
                </>
            ),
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
                    {back('method')}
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
                    {back(method)}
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
                        back(method)}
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
                            current: steps.indexOf(step) + 1,
                            total: steps.length,
                            name: t(`posts.import.step_names.${step}`),
                        })}
                    </DialogDescription>
                </DialogHeader>
                <div className="pt-6 pb-2">
                    <StepIndicator
                        label={t('posts.import.title')}
                        steps={steps.map((name) =>
                            t(`posts.import.step_names.${name}`),
                        )}
                        current={steps.indexOf(step)}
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
