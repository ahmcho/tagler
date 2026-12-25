import { ExternalLink } from 'lucide-react';
import { Button } from '@/components/tailgrids/core/button';
import { useTranslations } from '@/hooks/use-translations';

/**
 * Opens the public page of a record, or its preview, in a new tab. Pass it in
 * `footerStart` of an edit form.
 */
export function ViewOnlineButton({ url }: { url: string }) {
    const t = useTranslations();

    return (
        <Button
            type="button"
            appearance="outline"
            onPress={() => window.open(url, '_blank', 'noopener,noreferrer')}
        >
            <ExternalLink className="size-4" />
            {t('common.view_online')}
        </Button>
    );
}
