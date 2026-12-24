import { afterEach, describe, expect, it } from 'vitest';
import { backendUrl, setBackendPath } from '@/lib/backend-path';
import { translateBackendUrls } from '../../../vite-backend-path';

afterEach(() => setBackendPath('admin'));

describe('backendUrl', () => {
    it('replaces only a whole first segment', () => {
        setBackendPath('office');

        expect(backendUrl('/admin')).toBe('/office');
        expect(backendUrl('/admin/users/{user}')).toBe('/office/users/{user}');
        expect(backendUrl('/administrators')).toBe('/administrators');
        expect(backendUrl('/en/admin/users')).toBe('/en/admin/users');
    });
});

describe('translateBackendUrls', () => {
    it('makes the URL of a generated definition a getter', () => {
        const code = "index.definition = {\n    url: '/admin/users',\n}";

        expect(translateBackendUrls(code)).toContain(
            "get url() { return backendUrl('/admin/users') },",
        );
    });

    it('leaves a file without admin URLs alone', () => {
        expect(translateBackendUrls("url: '/media/{file}',")).toBeNull();
    });
});
