import { readFileSync } from 'node:fs';
import { describe, expect, it } from 'vitest';

import { automaticMetaText, plainText } from './automatic-meta';

type Fixture = {
    limit: number;
    cases: { name: string; html: string; expected: string | null }[];
};

// The same cases run against SeoMetaResolver::plainText() in tests/Feature/Meta/SeoMetaResolverTest.php.
const fixture = JSON.parse(
    readFileSync(
        new URL(
            '../../../../../tests/Fixtures/meta-plain-text.json',
            import.meta.url,
        ),
        'utf8',
    ),
) as Fixture;

describe('plainText', () => {
    it.each(fixture.cases)('$name', ({ html, expected }) => {
        expect(plainText(html, fixture.limit)).toBe(expected);
    });
});

describe('automaticMetaText', () => {
    it('uses the title and the plain text of an HTML body', () => {
        expect(
            automaticMetaText({
                title: ' About us ',
                body: '<p>We build <em>things</em>.</p>',
                bodyFormat: 'html',
            }),
        ).toEqual({
            seo_title: 'About us',
            seo_description: 'We build things.',
            og_title: 'About us',
        });
    });

    it('adds the suffix to the search title only, and not to an empty title', () => {
        const text = (title: string) =>
            automaticMetaText({
                title,
                body: '',
                bodyFormat: 'html',
                titleSuffix: ' | Tagler',
            });

        expect(text('About us')).toMatchObject({
            seo_title: 'About us | Tagler',
            og_title: 'About us',
        });
        expect(text(' ').seo_title).toBe('');
    });

    it('strips common Markdown syntax from a Markdown body', () => {
        expect(
            automaticMetaText({
                title: 'Docs',
                body: '# Heading\n\nSome **bold** text and a [link](https://example.test).\n\n- item',
                bodyFormat: 'markdown',
            }).seo_description,
        ).toBe('Heading Some bold text and a link. item');
    });

    it('gives an empty description for an empty body', () => {
        expect(
            automaticMetaText({ title: 'Empty', body: '', bodyFormat: 'html' })
                .seo_description,
        ).toBe('');
    });
});
