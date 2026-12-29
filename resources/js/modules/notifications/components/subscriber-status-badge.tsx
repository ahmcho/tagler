import { Badge } from '@/components/tailgrids/core/badge';
import { useTranslations } from '@/hooks/use-translations';
import { SubscriberStatusEnum } from '@/types/generated';

const COLORS = {
    [SubscriberStatusEnum.Active]: 'success',
    [SubscriberStatusEnum.Unconfirmed]: 'warning',
    [SubscriberStatusEnum.Unsubscribed]: 'gray',
} as const;

export function SubscriberStatusBadge({
    status,
}: {
    status: SubscriberStatusEnum;
}) {
    const t = useTranslations();

    return (
        <Badge color={COLORS[status]}>
            {t(`subscribers.statuses.${status}`)}
        </Badge>
    );
}
