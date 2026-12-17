import { Badge } from '@/components/tailgrids/core/badge';
import { useTranslations } from '@/hooks/use-translations';
import { ModelStatusEnum } from '@/types/generated';

type BadgeColor = 'success' | 'error';

const statusBadges: Record<
    ModelStatusEnum,
    { label: string; color: BadgeColor }
> = {
    [ModelStatusEnum.Active]: {
        label: 'common.status_active',
        color: 'success',
    },
    [ModelStatusEnum.Inactive]: {
        label: 'common.status_inactive',
        color: 'error',
    },
};

export function UserStatusBadge({ status }: { status: ModelStatusEnum }) {
    const t = useTranslations();
    const { label, color } = statusBadges[status];

    return (
        <Badge color={color} size="sm">
            {t(label)}
        </Badge>
    );
}
