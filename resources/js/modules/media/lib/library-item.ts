import type { MediaBatchSelection, MediaFolder, MediaRecord } from '../types';

/**
 * Composite pattern. A file is a leaf and a folder is a composite that holds child items. Every
 * item gives its selection key and the ids a batch endpoint needs. A composite adds its children.
 */
export interface LibraryItem {
    readonly key: string;
    batchSelection(): MediaBatchSelection;
}

export function fileKey(uuid: string): string {
    return `file:${uuid}`;
}

export function folderKey(folderId: number): string {
    return `folder:${folderId}`;
}

export class FileItem implements LibraryItem {
    readonly key: string;

    constructor(private readonly file: MediaRecord) {
        this.key = fileKey(file.id);
    }

    batchSelection(): MediaBatchSelection {
        return { files: [this.file.id], folders: [] };
    }
}

export class FolderItem implements LibraryItem {
    readonly key: string;

    constructor(
        private readonly folder: MediaFolder,
        private readonly children: readonly LibraryItem[] = [],
    ) {
        this.key = folderKey(folder.id);
    }

    batchSelection(): MediaBatchSelection {
        return mergeBatchSelections([
            { files: [], folders: [this.folder.id] },
            ...this.children.map((child) => child.batchSelection()),
        ]);
    }
}

/** The ids of every checked item, with duplicates removed. */
export function batchSelectionOf(
    items: readonly LibraryItem[],
): MediaBatchSelection {
    return mergeBatchSelections(items.map((item) => item.batchSelection()));
}

function mergeBatchSelections(
    parts: MediaBatchSelection[],
): MediaBatchSelection {
    return {
        files: [...new Set(parts.flatMap((part) => part.files))],
        folders: [...new Set(parts.flatMap((part) => part.folders))],
    };
}
