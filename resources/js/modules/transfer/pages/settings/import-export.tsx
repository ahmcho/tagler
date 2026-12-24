import { Head, router } from '@inertiajs/react';
import { Download } from 'lucide-react';
import { useEffect } from 'react';
import { showToast } from '@/components/flash-toaster';
import { Button } from '@/components/tailgrids/core/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/tailgrids/core/card';
import { useAbility } from '@/hooks/use-ability';
import { translate, useTranslations } from '@/hooks/use-translations';
import type { Translations } from '@/hooks/use-translations';
import { formatBytes } from '@/modules/media/lib/format';
import { ImportCard } from '@/modules/transfer/components/import-card';
import { TransferRunStatus } from '@/modules/transfer/components/transfer-run-status';
import { useTransfer } from '@/modules/transfer/components/use-transfer';
import type { TransferRun } from '@/modules/transfer/components/use-transfer';
import { download, index } from '@/routes/transfer';
import { TransferKindEnum, TransferStatusEnum } from '@/types/generated';

/** Holds the id of the run that this tab saw at work, until its toast shows. */
const WATCHED_RUN_KEY = 'transfer-watched-run';

type Props = {
    run: TransferRun | null;
    latestExport: { name: string; size: number; created_at: string } | null;
    maxUploadBytes: number;
};

export default function ImportExport({
    run: initialRun,
    latestExport,
    maxUploadBytes,
}: Props) {
    const t = useTranslations();
    const can = useAbility();

    /** The key goes away with the toast, so each run shows it once. */
    const announce = (run: TransferRun | null) => {
        if (
            run?.status !== TransferStatusEnum.Completed ||
            sessionStorage.getItem(WATCHED_RUN_KEY) !== run.id
        ) {
            return;
        }

        sessionStorage.removeItem(WATCHED_RUN_KEY);
        showToast({
            status: 'success',
            message: t(`transfer.${run.kind}_done`),
        });
    };

    const finish = (run: TransferRun) => {
        if (run.status !== TransferStatusEnum.Completed) {
            return;
        }

        if (run.kind === TransferKindEnum.Import) {
            // The texts, the settings and the address of the panel can all be new.
            // The loaded page shows the toast.
            window.location.assign(run.url ?? window.location.href);

            return;
        }

        announce(run);
        router.reload({ only: ['latestExport'] });
    };

    const { run, isActive, isStarting, start, inspectUpload } = useTransfer(
        initialRun,
        finish,
    );
    const isBusy = isActive || isStarting;
    const exportRun = run?.kind === TransferKindEnum.Export ? run : null;
    const activeRunId = isActive ? run?.id : undefined;

    useEffect(() => {
        if (activeRunId) {
            sessionStorage.setItem(WATCHED_RUN_KEY, activeRunId);
        }
    }, [activeRunId]);

    // The run can end during a page load, or while the user is on another page.
    useEffect(() => {
        announce(initialRun);
        // Only the run that the page opened with counts.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    const startExport = async () => {
        const error = await start();

        if (error !== null) {
            showToast({
                status: 'error',
                message:
                    error === 'request'
                        ? t('transfer.request_failed')
                        : t(`transfer.errors.${error}`),
            });
        }
    };

    return (
        <>
            <Head title={t('transfer.title')} />
            <div className="space-y-6">
                {can('transfer.export') && (
                    <Card>
                        <CardHeader>
                            <CardTitle>{t('transfer.export_title')}</CardTitle>
                            <CardDescription>
                                {t('transfer.export_description')}
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            {exportRun && <TransferRunStatus run={exportRun} />}
                            {latestExport ? (
                                <div className="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-base-200 px-4 py-3">
                                    <div className="min-w-0">
                                        <p className="font-medium text-title-50">
                                            {t('transfer.latest')}
                                        </p>
                                        <p className="text-sm">
                                            {latestExport.created_at} ·{' '}
                                            {formatBytes(latestExport.size)}
                                        </p>
                                    </div>
                                    <Button
                                        appearance="outline"
                                        onPress={() =>
                                            window.location.assign(
                                                download.url(),
                                            )
                                        }
                                    >
                                        <Download />
                                        {t('transfer.download')}
                                    </Button>
                                </div>
                            ) : (
                                <p>{t('transfer.no_export')}</p>
                            )}
                            <p className="text-sm">
                                {t('transfer.export_private')}
                            </p>
                        </CardContent>
                        <CardFooter>
                            <Button
                                disabled={isBusy}
                                onPress={() => void startExport()}
                            >
                                {t('transfer.export_button')}
                            </Button>
                        </CardFooter>
                    </Card>
                )}
                {can('transfer.import') && (
                    <ImportCard
                        run={run?.kind === TransferKindEnum.Import ? run : null}
                        isBusy={isBusy}
                        maxBytes={maxUploadBytes}
                        onInspect={inspectUpload}
                        onImport={start}
                    />
                )}
            </div>
        </>
    );
}

ImportExport.layout = ({ translations }: { translations: Translations }) => ({
    breadcrumbs: [
        { title: translate(translations, 'transfer.title'), href: index.url() },
    ],
});
