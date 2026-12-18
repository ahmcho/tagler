import {
    Download,
    FolderInput,
    FolderPlus,
    Images,
    RotateCcw,
    Trash2,
    Trash,
} from 'lucide-react';
import type { ComponentProps } from 'react';
import { useEffect, useState } from 'react';
import { showToast } from '@/components/flash-toaster';
import { BulkActionBar } from '@/components/resource/bulk-action-bar';
import type { PendingConfirm } from '@/components/resource/resource-confirm-dialog';
import { ResourceConfirmDialog } from '@/components/resource/resource-confirm-dialog';
import { ResourcePage } from '@/components/resource/resource-page';
import {
    Alert,
    AlertContent,
    AlertIndicator,
    AlertTitle,
} from '@/components/tailgrids/core/alert';
import { Button } from '@/components/tailgrids/core/button';
import {
    Card,
    CardContent,
    CardHeader,
} from '@/components/tailgrids/core/card';
import {
    Dialog,
    DialogBody,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/tailgrids/core/dialog';
import { Pagination } from '@/components/tailgrids/core/pagination';
import { useAbility } from '@/hooks/use-ability';
import { useSelection } from '@/hooks/use-selection';
import { translate, useTranslations } from '@/hooks/use-translations';
import type { Translations } from '@/hooks/use-translations';
import {
    batchDownloadUrl,
    folderDownloadUrl,
    mediaApi,
    MediaApiError,
} from '@/modules/media/api/media-api';
import { MediaBatchMoveDialog } from '@/modules/media/components/media-batch-move-dialog';
import { MediaBatchReportDialog } from '@/modules/media/components/media-batch-report-dialog';
import { MediaDetailsSheet } from '@/modules/media/components/media-details-sheet';
import { MediaFolderDialog } from '@/modules/media/components/media-folder-dialog';
import {
    MediaLibraryTable,
    MediaLibraryTableSkeleton,
} from '@/modules/media/components/media-library-table';
import {
    MediaLibraryTools,
    MediaSearchField,
    MediaUploadAction,
} from '@/modules/media/components/media-toolbar';
import { useMediaLibrary } from '@/modules/media/hooks/use-media-library';
import { childFolders, folderPath } from '@/modules/media/lib/format';
import {
    batchSelectionOf,
    FileItem,
    FolderItem,
} from '@/modules/media/lib/library-item';
import type { LibraryItem } from '@/modules/media/lib/library-item';
import type {
    MediaBatchReport,
    MediaCategory,
    MediaFolder,
    MediaFolderFilter,
    MediaLibraryQuery,
    MediaSort,
    MediaUploadLimits,
} from '@/modules/media/types';
import { library as mediaLibrary, index as mediaIndex } from '@/routes/media';

type Props = {
    upload: MediaUploadLimits;
    quotaBytes: number | null;
};

type FolderDialog =
    | { mode: 'create' }
    | { mode: 'rename'; folder: MediaFolder };

/** Reads the starting folder and search from the URL, for links from the dashboard. */
function initialQueryFromUrl(): Partial<MediaLibraryQuery> {
    const params = new URLSearchParams(window.location.search);
    const folder = params.get('folder');
    const search = params.get('search');

    return {
        folder: folder ? (Number(folder) as MediaFolderFilter) : 'root',
        search: search ?? '',
    };
}

/** The folder a new folder is created in. The root and the "all" view both mean the top level. */
function parentFolderFor(folder: MediaFolderFilter): number | null {
    return folder === 'root' || folder === 'all' ? null : folder;
}

/** Subfolders of the open folder. A search, a category or the trash shows files only. */
function visibleFolderRows(
    folders: MediaFolder[],
    query: MediaLibraryQuery,
): MediaFolder[] {
    if (
        query.trashed ||
        query.search.trim() !== '' ||
        query.category !== null
    ) {
        return [];
    }

    return childFolders(folders, query.folder);
}

/** The translation key of the folder dialog title. */
function folderDialogTitle(dialog: FolderDialog): string {
    return dialog.mode === 'rename'
        ? 'media.rename_folder'
        : 'media.new_folder';
}

function folderDialogInitialName(dialog: FolderDialog): string {
    return dialog.mode === 'rename' ? dialog.folder.name : '';
}

/** The translation key of the empty library message. */
function emptyLibraryMessage(trashed: boolean): string {
    return trashed ? 'media.trash_empty' : 'media.library_empty';
}

function FolderPathNav({
    path,
    onOpen,
}: {
    path: MediaFolder[];
    onOpen: (folder: MediaFolderFilter) => void;
}) {
    const t = useTranslations();

    return (
        <nav
            aria-label={t('media.folder_path')}
            className="flex flex-wrap items-center gap-1 text-sm text-text-100"
        >
            <button
                type="button"
                className="font-medium text-title-50 hover:underline"
                onClick={() => onOpen('root')}
            >
                {t('media.library')}
            </button>
            {path.map((folder) => (
                <span key={folder.id} className="flex items-center gap-1">
                    <span aria-hidden>/</span>
                    <button
                        type="button"
                        className="font-medium text-title-50 hover:underline"
                        onClick={() => onOpen(folder.id)}
                    >
                        {folder.name}
                    </button>
                </span>
            ))}
        </nav>
    );
}

function FolderDeleteDialog({
    folder,
    error,
    onCancel,
    onConfirm,
}: {
    folder: MediaFolder;
    error: string | null;
    onCancel: () => void;
    onConfirm: () => void;
}) {
    const t = useTranslations();

    return (
        <Dialog isOpen onOpenChange={(open) => !open && onCancel()}>
            <DialogHeader>
                <DialogTitle>
                    {t('media.delete_folder_title', { name: folder.name })}
                </DialogTitle>
            </DialogHeader>
            <DialogBody>
                <p className="text-sm text-text-100">
                    {t('media.delete_folder_description')}
                </p>
                {error && (
                    <p className="mt-2 text-sm text-error-500">{error}</p>
                )}
            </DialogBody>
            <DialogFooter>
                <Button
                    variant="primary"
                    appearance="outline"
                    onPress={onCancel}
                >
                    {t('common.cancel')}
                </Button>
                <Button variant="danger" onPress={onConfirm}>
                    {t('media.delete_folder')}
                </Button>
            </DialogFooter>
        </Dialog>
    );
}

type LibraryFiles = ReturnType<typeof useMediaLibrary>['files'];

type BatchReportState = { action: string; report: MediaBatchReport };

type MediaLibraryContentProps = {
    files: LibraryFiles;
    folderRows: MediaFolder[];
    canManageFolders: boolean;
    initialLoading: boolean;
    trashed: boolean;
    onOpenFolder: (folder: MediaFolder) => void;
    onRenameFolder: (folder: MediaFolder) => void;
    onDeleteFolder: (folder: MediaFolder) => void;
    onDownloadFolder: (folder: MediaFolder) => void;
    onOpenFile: ComponentProps<typeof MediaLibraryTable>['onOpenFile'];
    onPageChange: (page: number) => void;
    selection: ComponentProps<typeof MediaLibraryTable>['selection'];
};

/** The table, its placeholder on the first load, or the empty message, then the pager. */
function MediaLibraryContent({
    files,
    folderRows,
    canManageFolders,
    initialLoading,
    trashed,
    onOpenFolder,
    onRenameFolder,
    onDeleteFolder,
    onDownloadFolder,
    onOpenFile,
    onPageChange,
    selection,
}: MediaLibraryContentProps) {
    const t = useTranslations();
    const hasRows = files
        ? files.data.length > 0 || folderRows.length > 0
        : false;

    return (
        <CardContent className="space-y-6 p-6">
            {initialLoading ? (
                <div className="overflow-x-auto rounded-2xl border border-base-200">
                    <MediaLibraryTableSkeleton />
                </div>
            ) : files && hasRows ? (
                <div className="overflow-x-auto rounded-2xl border border-base-200">
                    <MediaLibraryTable
                        folders={folderRows}
                        files={files.data}
                        canManageFolders={canManageFolders}
                        onOpenFolder={onOpenFolder}
                        onRenameFolder={onRenameFolder}
                        onDeleteFolder={onDeleteFolder}
                        onDownloadFolder={onDownloadFolder}
                        onOpenFile={onOpenFile}
                        selection={selection}
                    />
                </div>
            ) : files ? (
                <p className="rounded-2xl border border-dashed border-base-200 p-10 text-center text-sm text-text-100">
                    {t(emptyLibraryMessage(trashed))}
                </p>
            ) : null}

            {files && files.meta.last_page > 1 && (
                <Pagination
                    currentPage={files.meta.current_page}
                    totalPages={files.meta.last_page}
                    onPageChange={onPageChange}
                />
            )}
        </CardContent>
    );
}

/**
 * The full library, opened from the dashboard's View All links. It lists folders and files and
 * lets the user move through folders, like a cloud drive.
 */
export default function MediaLibrary({ upload }: Props) {
    const t = useTranslations();
    const ability = useAbility();
    const [initial] = useState(initialQueryFromUrl);
    const library = useMediaLibrary({ ...initial, perPage: 20 });
    const [selectedId, setSelectedId] = useState<string | null>(null);
    const [folderDialog, setFolderDialog] = useState<FolderDialog | null>(null);
    const [folderToDelete, setFolderToDelete] = useState<MediaFolder | null>(
        null,
    );
    const [folderError, setFolderError] = useState<string | null>(null);

    const { query, files, folders, update } = library;
    const [searchInput, setSearchInput] = useState(query.search);
    const selection = useSelection<string>(JSON.stringify(query));
    const [moveOpen, setMoveOpen] = useState(false);
    const [pendingConfirm, setPendingConfirm] = useState<PendingConfirm | null>(
        null,
    );
    const [batchBusy, setBatchBusy] = useState(false);
    const [batchReport, setBatchReport] = useState<BatchReportState | null>(
        null,
    );

    useEffect(() => {
        const timer = window.setTimeout(() => {
            const search = searchInput.trim();

            if (search !== query.search) {
                update({ search });
            }
        }, 300);

        return () => window.clearTimeout(timer);
    }, [searchInput, query.search, update]);
    const selected = files?.data.find((file) => file.id === selectedId) ?? null;
    const canManageFolders = ability('media.folders');
    const path = folderPath(folders, query.folder);
    const folderRows = visibleFolderRows(folders, query);

    const abilities = {
        update: ability('media.update'),
        visibility: ability('media.visibility'),
        destroy: ability('media.destroy'),
        purge: ability('media.purge'),
    };

    function openFolder(folder: MediaFolder) {
        library.update({ folder: folder.id });
    }

    /** Runs one batch request. The selection clears, the list reloads, and skips or the result are shown. */
    async function runBatch(
        action: string,
        request: () => Promise<MediaBatchReport>,
    ): Promise<void> {
        setBatchBusy(true);

        try {
            const report = await request();

            selection.clear();
            library.refresh();

            if (report.skipped.length > 0) {
                setBatchReport({ action, report });
            } else {
                showToast({
                    status: 'success',
                    message: t('media.batch_done', {
                        action,
                        count: report.done,
                    }),
                });
            }
        } catch (failure) {
            showToast({
                status: 'error',
                message:
                    failure instanceof MediaApiError
                        ? failure.message
                        : t('media.batch_failed', { action }),
            });
        } finally {
            setBatchBusy(false);
        }
    }

    function requestFolderDelete(folder: MediaFolder) {
        setFolderError(null);
        setFolderToDelete(folder);
    }

    async function createOrRenameFolder(name: string) {
        if (folderDialog?.mode === 'rename') {
            await mediaApi.renameFolder(folderDialog.folder.id, name);
        } else {
            await mediaApi.createFolder(name, parentFolderFor(query.folder));
        }

        setFolderDialog(null);
        library.refresh();
    }

    async function deleteFolder() {
        if (!folderToDelete) {
            return;
        }

        try {
            await mediaApi.deleteFolder(folderToDelete.id);
            setFolderToDelete(null);
            setFolderError(null);
            library.refresh();
        } catch (failure) {
            setFolderError(
                failure instanceof MediaApiError
                    ? failure.message
                    : t('media.delete_folder_failed'),
            );
        }
    }

    const pageItems: LibraryItem[] = [
        ...folderRows.map((folder) => new FolderItem(folder)),
        ...(files?.data ?? []).map((file) => new FileItem(file)),
    ];
    const batch = batchSelectionOf(
        pageItems.filter((item) => selection.isSelected(item.key)),
    );
    const trashed = query.trashed;
    const canMove =
        (batch.files.length === 0 || ability('media.update')) &&
        (batch.folders.length === 0 || canManageFolders);
    const canTrash =
        ability('media.destroy') &&
        (batch.folders.length === 0 || canManageFolders);

    const batchActions = [
        {
            key: 'move',
            label: t('media.move'),
            icon: <FolderInput className="size-4" />,
            hidden: trashed || !canMove,
            onAction: () => setMoveOpen(true),
        },
        {
            key: 'download',
            label: t('common.download'),
            icon: <Download className="size-4" />,
            hidden: trashed,
            onAction: () => {
                window.location.href = batchDownloadUrl(batch);
            },
        },
        {
            key: 'trash',
            label: t('media.move_to_trash'),
            icon: <Trash2 className="size-4" />,
            tone: 'danger' as const,
            hidden: trashed || !canTrash,
            onAction: () =>
                setPendingConfirm({
                    title: t('media.move_to_trash_title'),
                    description: t('media.move_to_trash_description'),
                    confirmLabel: t('media.move_to_trash'),
                    icon: <Trash2 className="size-5" />,
                    tone: 'danger',
                    run: ({ onFinish }) => {
                        void runBatch(t('media.move_to_trash'), () =>
                            mediaApi.batchTrash(batch),
                        ).finally(onFinish);
                    },
                }),
        },
        {
            key: 'restore',
            label: t('common.restore'),
            icon: <RotateCcw className="size-4" />,
            hidden: !trashed || !ability('media.destroy'),
            onAction: () =>
                void runBatch(t('common.restore'), () =>
                    mediaApi.batchRestore(batch.files),
                ),
        },
        {
            key: 'purge',
            label: t('media.delete_permanently'),
            icon: <Trash className="size-4" />,
            tone: 'danger' as const,
            hidden: !trashed || !ability('media.purge'),
            onAction: () =>
                setPendingConfirm({
                    title: t('media.delete_permanently_title'),
                    description: t('media.delete_permanently_description'),
                    confirmLabel: t('media.delete_permanently'),
                    icon: <Trash className="size-5" />,
                    tone: 'danger',
                    run: ({ onFinish }) => {
                        void runBatch(t('media.delete_permanently'), () =>
                            mediaApi.batchPurge(batch.files),
                        ).finally(onFinish);
                    },
                }),
        },
    ];

    return (
        <ResourcePage title={t('media.library')}>
            <div className="space-y-6">
                <h1 className="text-xl font-semibold text-title-50">
                    {t('media.library')}
                </h1>

                {library.error && (
                    <Alert status="error" className="max-w-none">
                        <AlertIndicator />
                        <AlertContent>
                            <AlertTitle>{library.error}</AlertTitle>
                        </AlertContent>
                    </Alert>
                )}

                <Card className="gap-0 rounded-2xl border border-base-200 bg-card-background-50">
                    <CardHeader className="flex flex-col gap-3 border-b border-base-100/60 p-6">
                        <FolderPathNav
                            path={path}
                            onOpen={(folder) => library.update({ folder })}
                        />
                        <div className="flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
                            <div className="flex shrink-0 items-center gap-3">
                                <MediaSearchField
                                    search={searchInput}
                                    onSearch={setSearchInput}
                                />
                                <MediaUploadAction
                                    limits={upload}
                                    folder={query.folder}
                                    canUpload={
                                        ability('media.store') && !query.trashed
                                    }
                                    onUploaded={() => library.refresh()}
                                />
                            </div>
                            <div className="flex flex-col gap-3 md:flex-row md:flex-wrap md:items-center xl:justify-end">
                                <MediaLibraryTools
                                    sort={query.sort}
                                    category={query.category}
                                    trashed={query.trashed}
                                    canCreateFolder={canManageFolders}
                                    onSort={(sort: MediaSort) =>
                                        library.update({ sort })
                                    }
                                    onCategory={(
                                        category: MediaCategory | null,
                                    ) => library.update({ category })}
                                    onToggleTrash={() =>
                                        library.update({
                                            trashed: !query.trashed,
                                        })
                                    }
                                    onNewFolder={() =>
                                        setFolderDialog({ mode: 'create' })
                                    }
                                />
                            </div>
                        </div>
                    </CardHeader>

                    {selection.count > 0 && (
                        <div className="px-6 pt-6">
                            <BulkActionBar
                                count={selection.count}
                                actions={batchActions}
                                onClear={selection.clear}
                                busy={batchBusy}
                            />
                        </div>
                    )}

                    <MediaLibraryContent
                        files={files}
                        folderRows={folderRows}
                        canManageFolders={canManageFolders}
                        initialLoading={files === null && !library.error}
                        trashed={query.trashed}
                        onOpenFolder={openFolder}
                        onRenameFolder={(folder) =>
                            setFolderDialog({ mode: 'rename', folder })
                        }
                        onDeleteFolder={requestFolderDelete}
                        onDownloadFolder={(folder) => {
                            window.location.href = folderDownloadUrl(folder.id);
                        }}
                        onOpenFile={(file) => setSelectedId(file.id)}
                        onPageChange={(page) => library.update({ page })}
                        selection={selection}
                    />
                </Card>

                <MediaDetailsSheet
                    file={selected}
                    folders={folders}
                    abilities={abilities}
                    inTrash={query.trashed}
                    onClose={() => setSelectedId(null)}
                    onChanged={(updated) => library.replaceFile(updated)}
                    onRemoved={(uuid) => {
                        library.removeFile(uuid);
                        setSelectedId(null);
                        library.refresh();
                    }}
                    onStructureChanged={() => library.refresh()}
                />

                {folderDialog && (
                    <MediaFolderDialog
                        title={t(folderDialogTitle(folderDialog))}
                        initialName={folderDialogInitialName(folderDialog)}
                        onSubmit={createOrRenameFolder}
                        onClose={() => setFolderDialog(null)}
                    />
                )}

                {moveOpen && (
                    <MediaBatchMoveDialog
                        folders={folders}
                        excludedFolderIds={batch.folders}
                        itemCount={selection.count}
                        busy={batchBusy}
                        onClose={() => setMoveOpen(false)}
                        onSubmit={(folderId) => {
                            setMoveOpen(false);
                            void runBatch(t('media.move'), () =>
                                mediaApi.batchMove(batch, folderId),
                            );
                        }}
                    />
                )}

                {batchReport && (
                    <MediaBatchReportDialog
                        action={batchReport.action}
                        report={batchReport.report}
                        onClose={() => setBatchReport(null)}
                    />
                )}

                <ResourceConfirmDialog
                    pending={pendingConfirm}
                    onClose={() => setPendingConfirm(null)}
                    onConfirm={() =>
                        pendingConfirm?.run({
                            onFinish: () => setPendingConfirm(null),
                        })
                    }
                />

                {folderToDelete && (
                    <FolderDeleteDialog
                        folder={folderToDelete}
                        error={folderError}
                        onCancel={() => setFolderToDelete(null)}
                        onConfirm={deleteFolder}
                    />
                )}
            </div>
        </ResourcePage>
    );
}

MediaLibrary.layout = (page: { translations: Translations }) => ({
    breadcrumbs: [
        {
            title: translate(page.translations, 'media.file_manager'),
            href: mediaIndex.url(),
            icon: <Images />,
        },
        {
            title: translate(page.translations, 'media.library'),
            href: mediaLibrary.url(),
            icon: <FolderPlus />,
        },
    ],
});
