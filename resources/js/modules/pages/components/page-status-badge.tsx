import { Badge } from '@/components/tailgrids/core/badge';
import { useTranslations } from '@/hooks/use-translations';
import type { PageStatus } from '@/modules/pages/components/page-form';

const statusBadge: Record<
    PageStatus,
    { label: string; color: 'warning' | 'success' | 'primary' }
> = {
    draft: { label: 'common.draft', color: 'warning' },
    published: { label: 'common.published', color: 'success' },
    scheduled: { label: 'common.scheduled', color: 'primary' },
};

export function PageStatusBadge({ status }: { status: PageStatus }) {
    const t = useTranslations();
    const { label, color } = statusBadge[status];

    return (
        <Badge color={color} size="md">
            {t(label)}
        </Badge>
    );
}
