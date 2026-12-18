import { useState } from 'react';
import { SelectField } from '@/components/select-field';
import { Button } from '@/components/tailgrids/core/button';
import {
    Dialog,
    DialogBody,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/tailgrids/core/dialog';
import { useTranslations } from '@/hooks/use-translations';
import { folderPath } from '../lib/format';
import type { MediaFolder } from '../types';

const ROOT_VALUE = 'root';

type MediaBatchMoveDialogProps = {
    folders: MediaFolder[];
    /** Folders that are being moved. They cannot be the destination. */
    excludedFolderIds: number[];
    itemCount: number;
    busy: boolean;
    onSubmit: (folderId: number | null) => void;
    onClose: () => void;
};

/** Picks the destination folder for a batch move. The root is the first option. */
export function MediaBatchMoveDialog({
    folders,
    excludedFolderIds,
    itemCount,
    busy,
    onSubmit,
    onClose,
}: MediaBatchMoveDialogProps) {
    const t = useTranslations();
    const [destination, setDestination] = useState(ROOT_VALUE);

    const options = [
        { value: ROOT_VALUE, label: t('media.library_root') },
        ...folders
            .filter((folder) => !excludedFolderIds.includes(folder.id))
            .map((folder) => ({
                value: String(folder.id),
                label: [
                    t('media.library'),
                    ...folderPath(folders, folder.id).map((item) => item.name),
                ].join(' / '),
            })),
    ];

    return (
        <Dialog isOpen onOpenChange={(open) => !open && onClose()}>
            <DialogHeader>
                <DialogTitle>
                    {t('media.move_items', { count: itemCount })}
                </DialogTitle>
            </DialogHeader>
            <DialogBody>
                <SelectField
                    label={t('media.destination_folder')}
                    value={destination}
                    onChange={setDestination}
                    options={options}
                />
            </DialogBody>
            <DialogFooter>
                <Button appearance="outline" onPress={onClose}>
                    {t('common.cancel')}
                </Button>
                <Button
                    disabled={busy}
                    onPress={() =>
                        onSubmit(
                            destination === ROOT_VALUE
                                ? null
                                : Number(destination),
                        )
                    }
                >
                    {t('media.move_here')}
                </Button>
            </DialogFooter>
        </Dialog>
    );
}
