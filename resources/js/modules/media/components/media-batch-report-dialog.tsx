import { Button } from '@/components/tailgrids/core/button';
import {
    Dialog,
    DialogBody,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/tailgrids/core/dialog';
import { useTranslations } from '@/hooks/use-translations';
import type { MediaBatchReport } from '../types';

type MediaBatchReportDialogProps = {
    action: string;
    report: MediaBatchReport;
    onClose: () => void;
};

/** Lists the items a batch skipped, with the reason for each one. */
export function MediaBatchReportDialog({
    action,
    report,
    onClose,
}: MediaBatchReportDialogProps) {
    const t = useTranslations();

    return (
        <Dialog isOpen onOpenChange={(open) => !open && onClose()}>
            <DialogHeader>
                <DialogTitle>
                    {t('media.batch_skipped_title', { action })}
                </DialogTitle>
            </DialogHeader>
            <DialogBody>
                <p className="text-sm text-text-100">
                    {t('media.batch_skipped_summary', {
                        done: report.done,
                        skipped: report.skipped.length,
                    })}
                </p>
                <ul className="mt-3 max-h-64 space-y-2 overflow-y-auto text-sm">
                    {report.skipped.map((item) => (
                        <li key={`${item.type}-${item.id}`}>
                            <span className="font-medium text-title-50">
                                {item.name}
                            </span>
                            <span className="text-text-100">
                                {' '}
                                — {item.reason}
                            </span>
                        </li>
                    ))}
                </ul>
            </DialogBody>
            <DialogFooter>
                <Button onPress={onClose}>{t('common.close')}</Button>
            </DialogFooter>
        </Dialog>
    );
}
