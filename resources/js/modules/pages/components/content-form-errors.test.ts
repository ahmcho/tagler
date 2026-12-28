import { describe, expect, it } from 'vitest';

import { errorsOfTab, firstErrorLocation } from './content-form-errors';

describe('errorsOfTab', () => {
    it('splits content, meta, code and social errors', () => {
        const errors = {
            status: 'a',
            'translations.en.slug': 'b',
            'translations.en.meta.seo_title': 'c',
            code: 'd',
            social_posts: 'e',
            'social_posts.0.url': 'f',
        };

        expect(Object.keys(errorsOfTab(errors, 'content'))).toEqual([
            'status',
            'translations.en.slug',
        ]);
        expect(Object.keys(errorsOfTab(errors, 'search'))).toEqual([
            'translations.en.meta.seo_title',
        ]);
        expect(Object.keys(errorsOfTab(errors, 'code'))).toEqual(['code']);
        expect(Object.keys(errorsOfTab(errors, 'social'))).toEqual([
            'social_posts',
            'social_posts.0.url',
        ]);
    });
});

describe('firstErrorLocation', () => {
    it('returns null without errors', () => {
        expect(firstErrorLocation({}, 'en')).toBeNull();
    });

    it('opens the language that has the error', () => {
        expect(
            firstErrorLocation(
                { code: 'x', 'translations.ru.meta.og_title': 'x' },
                'en',
            ),
        ).toEqual({ tab: 'search', locale: 'ru' });
    });

    it('keeps the active language when it or a shared field has an error', () => {
        expect(
            firstErrorLocation(
                { 'translations.az.title': 'x', 'translations.en.title': 'x' },
                'en',
            ),
        ).toEqual({ tab: 'content', locale: 'en' });
        expect(
            firstErrorLocation(
                { 'translations.az.title': 'x', status: 'x' },
                'en',
            ),
        ).toEqual({ tab: 'content', locale: 'en' });
        expect(firstErrorLocation({ code: 'x' }, 'en')).toEqual({
            tab: 'code',
            locale: 'en',
        });
    });
});
