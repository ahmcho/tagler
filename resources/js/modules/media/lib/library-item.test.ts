import { describe, expect, it } from 'vitest';
import type { MediaFolder, MediaRecord } from '../types';
import { batchSelectionOf, FileItem, FolderItem } from './library-item';

const file = (id: string) => ({ id }) as MediaRecord;
const folder = (id: number, name: string) => ({ id, name }) as MediaFolder;

describe('FileItem', () => {
    it('is a leaf that selects only its own file', () => {
        const item = new FileItem(file('a1'));

        expect(item.key).toBe('file:a1');
        expect(item.batchSelection()).toEqual({ files: ['a1'], folders: [] });
    });
});

describe('FolderItem', () => {
    it('is a composite that selects itself and every child', () => {
        const nested = new FolderItem(folder(2, 'Inner'), [
            new FileItem(file('deep')),
        ]);
        const item = new FolderItem(folder(1, 'Outer'), [
            nested,
            new FileItem(file('top')),
        ]);

        expect(item.key).toBe('folder:1');
        expect(item.batchSelection()).toEqual({
            files: ['deep', 'top'],
            folders: [1, 2],
        });
    });
});

describe('batchSelectionOf', () => {
    it('combines checked items and removes duplicates', () => {
        const shared = new FileItem(file('x'));
        const selection = batchSelectionOf([
            shared,
            new FolderItem(folder(5, 'Box'), [shared]),
        ]);

        expect(selection).toEqual({ files: ['x'], folders: [5] });
    });
});
