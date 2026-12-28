import type { SocialNetworkOption } from '@/modules/blog/components/social-post-fields';

/**
 * The network that owns the host of the address, or null. The patterns come from the server, which checks the
 * address again on save.
 */
export function socialNetworkOfUrl(
    networks: Pick<SocialNetworkOption, 'value' | 'hostPattern'>[],
    url: string,
) {
    if (!URL.canParse(url)) {
        return null;
    }

    const { hostname } = new URL(url);

    return (
        networks.find(({ hostPattern }) =>
            new RegExp(hostPattern).test(hostname),
        )?.value ?? null
    );
}
