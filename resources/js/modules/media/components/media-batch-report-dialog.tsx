import { Button } from '@/components/tailgrids/core/button';
import {
    Dialog,
    DialogBody,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/tailgrids/core/dialog';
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
    return (
        <Dialog isOpen onOpenChange={(open) => !open && onClose()}>
            <DialogHeader>
                <DialogTitle>{action}: some items were skipped</DialogTitle>
            </DialogHeader>
            <DialogBody>
                <p className="text-sm text-text-100">
                    {report.done} done. {report.skipped.length} not changed:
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
                <Button onPress={onClose}>Close</Button>
            </DialogFooter>
        </Dialog>
    );
}
