import { Badge } from '@/components/tailgrids/core/badge';
import { useTranslations } from '@/hooks/use-translations';
import { DeliveryStatusEnum, NotificationStatusEnum } from '@/types/generated';

const MESSAGE_COLORS = {
    [NotificationStatusEnum.Draft]: 'gray',
    [NotificationStatusEnum.Scheduled]: 'primary',
    [NotificationStatusEnum.Sending]: 'warning',
    [NotificationStatusEnum.Sent]: 'success',
    [NotificationStatusEnum.Cancelled]: 'error',
} as const;

const DELIVERY_COLORS = {
    [DeliveryStatusEnum.Waiting]: 'gray',
    [DeliveryStatusEnum.Queued]: 'warning',
    [DeliveryStatusEnum.Sent]: 'success',
    [DeliveryStatusEnum.Failed]: 'error',
    [DeliveryStatusEnum.Cancelled]: 'gray',
} as const;

export function NotificationStatusBadge({
    status,
}: {
    status: NotificationStatusEnum;
}) {
    const t = useTranslations();

    return (
        <Badge color={MESSAGE_COLORS[status]}>
            {t(`notifications.statuses.${status}`)}
        </Badge>
    );
}

export function DeliveryStatusBadge({
    status,
}: {
    status: DeliveryStatusEnum;
}) {
    const t = useTranslations();

    return (
        <Badge color={DELIVERY_COLORS[status]}>
            {t(`notifications.delivery_statuses.${status}`)}
        </Badge>
    );
}
