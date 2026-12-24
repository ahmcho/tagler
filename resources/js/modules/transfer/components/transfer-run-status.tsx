import { RunAlert, RunSteps } from '@/components/run-parts';
import { useTranslations } from '@/hooks/use-translations';
import type { TransferRun } from '@/modules/transfer/components/use-transfer';
import {
    TransferKindEnum,
    TransferStatusEnum,
    TransferStepEnum,
} from '@/types/generated';

const STEPS = {
    [TransferKindEnum.Export]: [
        TransferStepEnum.Data,
        TransferStepEnum.Files,
        TransferStepEnum.Finishing,
    ],
    [TransferKindEnum.Import]: [
        TransferStepEnum.Checking,
        TransferStepEnum.Files,
        TransferStepEnum.Data,
        TransferStepEnum.Finishing,
    ],
};

/** The live steps of a run, then its result. */
export function TransferRunStatus({ run }: { run: TransferRun }) {
    const t = useTranslations();

    if (run.is_active) {
        return (
            <div className="space-y-4">
                <RunSteps
                    steps={STEPS[run.kind].map((step) => ({
                        value: step,
                        label: t(`transfer.steps.${step}`),
                    }))}
                    active={run.step}
                    status="active"
                    current={run.current}
                    total={run.total}
                    countLabel={t('transfer.progress', {
                        current: run.current,
                        total: run.total,
                    })}
                />
                <p className="text-sm">
                    {run.status === TransferStatusEnum.Queued &&
                        `${t('transfer.queued')} `}
                    {t('transfer.can_leave')}
                </p>
            </div>
        );
    }

    if (run.status === TransferStatusEnum.Completed) {
        return (
            <RunAlert status="success" title={t(`transfer.${run.kind}_done`)} />
        );
    }

    return (
        <RunAlert status="error" title={t(`transfer.${run.kind}_failed`)}>
            {run.error && t(`transfer.errors.${run.error}`)}
        </RunAlert>
    );
}
