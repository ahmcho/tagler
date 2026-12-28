import { useHttp } from '@inertiajs/react';
import { useEffect, useEffectEvent, useState } from 'react';
import { Button } from '@/components/tailgrids/core/button';
import { useTranslations } from '@/hooks/use-translations';
import type { SocialNetworkOption } from '@/modules/blog/components/social-post-fields';
import { socialPreview } from '@/routes/posts';
import { SocialPostFormatEnum } from '@/types/generated';
import { cn } from '@/utils/cn';

const DEBOUNCE_MS = 500;

type Preview = {
    embed_url: string | null;
    format: SocialPostFormatEnum | null;
};

const FORMAT_CLASSES: Record<SocialPostFormatEnum, string> = {
    [SocialPostFormatEnum.Landscape]: 'aspect-video max-w-xl',
    [SocialPostFormatEnum.Portrait]: 'h-160 max-w-90',
    [SocialPostFormatEnum.Card]: 'h-160 max-w-[550px]',
};

/**
 * The linked post as the network shows it. The server makes the iframe address. An address that is not one post shows
 * nothing here, because the save gives the error. Set a `key` from the network and the address, so a new address
 * starts hidden.
 */
export function SocialPostPreview({
    network,
    url,
}: {
    network: SocialNetworkOption;
    url: string;
}) {
    const t = useTranslations();
    const { submit } = useHttp();
    const [preview, setPreview] = useState<Preview | null>(null);
    const [isShown, setIsShown] = useState(false);

    const loadPreview = useEffectEvent(
        () =>
            submit(
                socialPreview({ query: { network: network.value, url } }),
            ) as Promise<Preview>,
    );

    useEffect(() => {
        let active = true;

        const timer = window.setTimeout(() => {
            loadPreview()
                .then((loaded) => {
                    if (active) {
                        setPreview(loaded);
                    }
                })
                // Without a preview the form still works.
                .catch(() => undefined);
        }, DEBOUNCE_MS);

        return () => {
            active = false;
            window.clearTimeout(timer);
        };
    }, []);

    if (!preview?.embed_url || !preview.format) {
        return null;
    }

    return (
        <div className="flex flex-col items-start gap-4">
            <Button
                appearance="outline"
                aria-expanded={isShown}
                onPress={() => setIsShown(!isShown)}
            >
                {t(
                    isShown
                        ? 'posts.social.preview_hide'
                        : 'posts.social.preview_show',
                )}
            </Button>
            {isShown && (
                <iframe
                    src={preview.embed_url}
                    title={t('posts.social.preview_title', {
                        network: network.label,
                    })}
                    referrerPolicy="strict-origin-when-cross-origin"
                    allow="encrypted-media; fullscreen; picture-in-picture"
                    className={cn(
                        'w-full rounded-lg border border-base-200 bg-white',
                        FORMAT_CLASSES[preview.format],
                    )}
                />
            )}
        </div>
    );
}
