import { describe, expect, it } from 'vitest';
import { SocialNetworkEnum } from '@/types/generated';

import { socialNetworkOfUrl } from './social-network-of-url';

const networks = [
    {
        value: SocialNetworkEnum.YouTube,
        hostPattern: '(^|\\.)(youtube\\.com|youtu\\.be)$',
    },
    { value: SocialNetworkEnum.X, hostPattern: '(^|\\.)(x\\.com)$' },
];

describe('socialNetworkOfUrl', () => {
    it.each([
        ['https://youtu.be/dQw4w9WgXcQ', SocialNetworkEnum.YouTube],
        ['https://M.YouTube.com/shorts/abc', SocialNetworkEnum.YouTube],
        ['https://x.com/jack/status/20', SocialNetworkEnum.X],
        ['https://netflix.com/jack', null],
        ['https://youtube.com.evil.com/watch', null],
        ['https://evil.com/youtube.com', null],
        ['youtube.com/watch', null],
        ['', null],
    ])('%s gives %s', (url, network) => {
        expect(socialNetworkOfUrl(networks, url)).toBe(network);
    });
});
