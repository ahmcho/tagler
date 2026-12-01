import { describe, expect, it } from 'vitest';
import type { MediaLibraryQuery } from '../types';
import { batchDownloadUrl, libraryUrl } from './media-api';

const baseQuery: MediaLibraryQuery = {
    folder: 'root',
    search: '',
    category: null,
    sort: 'created_desc',
    trashed: false,
    page: 1,
    perPage: 20,
};

describe('libraryUrl', () => {
    it('sends the trash flag as 1, which the server accepts', () => {
        const url = new URL(
            libraryUrl({ ...baseQuery, trashed: true }),
            'http://app.test',
        );

        expect(url.searchParams.get('trashed')).toBe('1');
    });

    it('leaves the trash flag out when the trash is closed', () => {
        const url = new URL(libraryUrl(baseQuery), 'http://app.test');

        expect(url.searchParams.has('trashed')).toBe(false);
    });
});

describe('batchDownloadUrl', () => {
    it('sends every checked file and folder as its own query value', () => {
        const url = new URL(
            batchDownloadUrl({
                files: ['a1b2', 'c3d4'],
                folders: [7, 9],
            }),
            'http://app.test',
        );

        expect(url.pathname).toBe('/admin/media/batch/download');
        expect(url.searchParams.getAll('files[]')).toEqual(['a1b2', 'c3d4']);
        expect(url.searchParams.getAll('folders[]')).toEqual(['7', '9']);
    });
});
