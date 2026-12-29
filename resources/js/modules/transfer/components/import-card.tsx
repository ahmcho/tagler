import { TriangleAlert, Upload } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { showToast } from '@/components/flash-toaster';
import { ResourceConfirmDialog } from '@/components/resource/resource-confirm-dialog';
import { RunAlert, SummaryList } from '@/components/run-parts';
import { Button } from '@/components/tailgrids/core/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/tailgrids/core/card';
import { Progress } from '@/components/tailgrids/core/progress';
import { useTranslations } from '@/hooks/use-translations';
import { formatBytes } from '@/modules/media/lib/format';
import { TransferRunStatus } from '@/modules/transfer/components/transfer-run-status';
import type {
    TransferError,
    TransferManifest,
    TransferRun,
} from '@/modules/transfer/components/use-transfer';
import { upload } from '@/routes/transfer';
import { TransferTableEnum } from '@/types/generated';
import { uploadInChunks } from '@/utils/upload-in-chunks';

/** The tables that a user knows. The others hold parts of them. */
const SHOWN_TABLES = [
    TransferTableEnum.Settings,
    TransferTableEnum.Translations,
    TransferTableEnum.Themes,
    TransferTableEnum.Media,
    TransferTableEnum.Pages,
    TransferTableEnum.Posts,
    TransferTableEnum.Series,
    TransferTableEnum.Categories,
    TransferTableEnum.Tags,
];

type Props = {
    /** The newest run, when it is an import. */
    run: TransferRun | null;
    isBusy: boolean;
    maxBytes: number;
    onInspect: (uploadId: string) => Promise<TransferManifest | TransferError>;
    onImport: (uploadId: string) => Promise<TransferError | null>;
};

type Selection =
    | { step: 'uploading'; name: string; percent: number }
    | { step: 'ready'; uploadId: string; manifest: TransferManifest }
    | { step: 'failed'; message: string };

/** Uploads a zip, shows what it holds and imports it after a confirmation. */
export function ImportCard({
    run,
    isBusy,
    maxBytes,
    onInspect,
    onImport,
}: Props) {
    const t = useTranslations();
    const input = useRef<HTMLInputElement>(null);
    const abort = useRef<AbortController | null>(null);
    const [selection, setSelection] = useState<Selection | null>(null);
    const [isConfirming, setIsConfirming] = useState(false);
    const isUploading = selection?.step === 'uploading';

    useEffect(() => () => abort.current?.abort(), []);

    const errorText = (error: TransferError) =>
        error === 'request'
            ? t('transfer.request_failed')
            : t(`transfer.errors.${error}`);

    const choose = async (file: File) => {
        if (file.size > maxBytes) {
            setSelection({
                step: 'failed',
                message: t('transfer.too_large', {
                    size: formatBytes(maxBytes),
                }),
            });

            return;
        }

        const controller = new AbortController();
        abort.current = controller;
        const showPercent = (percent: number) =>
            setSelection({ step: 'uploading', name: file.name, percent });
        showPercent(0);

        try {
            const uploadId = await uploadInChunks({
                url: upload.url(),
                file,
                onProgress: showPercent,
                signal: controller.signal,
            });
            const result = await onInspect(uploadId);

            setSelection(
                typeof result === 'string'
                    ? { step: 'failed', message: errorText(result) }
                    : { step: 'ready', uploadId, manifest: result },
            );
        } catch {
            if (!controller.signal.aborted) {
                setSelection({
                    step: 'failed',
                    message: t('transfer.upload_failed'),
                });
            }
        }
    };

    const confirm = async () => {
        setIsConfirming(false);

        if (selection?.step !== 'ready') {
            return;
        }

        const error = await onImport(selection.uploadId);

        if (error === null) {
            setSelection(null);
        } else {
            // The zip stays on the server, so the user can try again.
            showToast({ status: 'error', message: errorText(error) });
        }
    };

    return (
        <Card>
            <CardHeader>
                <CardTitle>{t('transfer.import_title')}</CardTitle>
                <CardDescription>
                    {t('transfer.import_description')}
                </CardDescription>
            </CardHeader>
            <CardContent className="space-y-4">
                {selection === null && run && <TransferRunStatus run={run} />}
                {selection?.step === 'uploading' && (
                    <div className="space-y-2" aria-live="polite">
                        <p className="break-all">
                            {selection.percent < 100
                                ? t('transfer.uploading', {
                                      name: selection.name,
                                  })
                                : t('transfer.reading')}
                        </p>
                        <Progress
                            progress={selection.percent}
                            withLabel
                            className="max-w-none"
                        />
                    </div>
                )}
                {selection?.step === 'failed' && (
                    <RunAlert status="error" title={selection.message} />
                )}
                {selection?.step === 'ready' && (
                    <SummaryList
                        rows={[
                            {
                                label: t('transfer.source'),
                                value: selection.manifest.app_name,
                                detail: selection.manifest.source_url,
                            },
                            {
                                label: t('transfer.created_at'),
                                value: selection.manifest.created_at,
                            },
                            ...SHOWN_TABLES.map((table) => ({
                                label: t(`transfer.tables.${table}`),
                                value: selection.manifest.tables[table],
                            })),
                            {
                                label: t('transfer.files'),
                                value: selection.manifest.files,
                            },
                            ...(selection.manifest.missing_files > 0
                                ? [
                                      {
                                          label: t('transfer.missing_files'),
                                          value: selection.manifest
                                              .missing_files,
                                      },
                                  ]
                                : []),
                        ]}
                    />
                )}
            </CardContent>
            <CardFooter className="items-center">
                <input
                    ref={input}
                    type="file"
                    accept=".zip,application/zip"
                    className="hidden"
                    aria-label={t('transfer.choose')}
                    onChange={(event) => {
                        const file = event.target.files?.[0];
                        event.target.value = '';

                        if (file) {
                            void choose(file);
                        }
                    }}
                />
                <p className="text-sm text-text-100 sm:mr-auto">
                    {t('transfer.hint', { size: formatBytes(maxBytes) })}
                </p>
                <div className="flex flex-wrap gap-3">
                    <Button
                        appearance="outline"
                        disabled={isBusy || isUploading}
                        onPress={() => input.current?.click()}
                    >
                        <Upload />
                        {t(
                            selection?.step === 'ready'
                                ? 'transfer.choose_other'
                                : 'transfer.choose',
                        )}
                    </Button>
                    {selection?.step === 'ready' && (
                        <Button
                            variant="danger"
                            disabled={isBusy}
                            onPress={() => setIsConfirming(true)}
                        >
                            {t('transfer.import_button')}
                        </Button>
                    )}
                </div>
            </CardFooter>
            <ResourceConfirmDialog
                pending={
                    isConfirming
                        ? {
                              title: t('transfer.confirm_title'),
                              description: t('transfer.confirm_description'),
                              confirmLabel: t('transfer.confirm_button'),
                              icon: <TriangleAlert />,
                              tone: 'danger',
                              run: () => undefined,
                          }
                        : null
                }
                onClose={() => setIsConfirming(false)}
                onConfirm={() => void confirm()}
            />
        </Card>
    );
}
