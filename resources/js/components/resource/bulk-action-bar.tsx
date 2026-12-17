import type { ReactNode } from 'react';
import { Button } from '@/components/tailgrids/core/button';
import { useTranslations } from '@/hooks/use-translations';

export type BulkAction = {
    key: string;
    label: string;
    icon: ReactNode;
    tone?: 'default' | 'danger';
    /** Hidden actions are not shown. Use it for permissions. */
    hidden?: boolean;
    onAction: () => void;
};

type BulkActionBarProps = {
    count: number;
    actions: BulkAction[];
    onClear: () => void;
    busy?: boolean;
};

/**
 * A bar above a list that shows the checked count and the actions for the checked rows. It knows
 * nothing about the data, so any list page can pass its own actions. It renders nothing when
 * nothing is checked.
 */
export function BulkActionBar({
    count,
    actions,
    onClear,
    busy = false,
}: BulkActionBarProps) {
    const t = useTranslations();

    if (count === 0) {
        return null;
    }

    const visibleActions = actions.filter((action) => !action.hidden);

    return (
        <div
            role="toolbar"
            aria-label={t('common.checked_items')}
            className="flex flex-col gap-3 rounded-2xl border border-primary-200 bg-primary-50 px-4 py-3 md:flex-row md:items-center md:justify-between dark:border-primary-500/30 dark:bg-primary-500/10"
        >
            <p className="text-sm font-medium text-title-50">
                {t('common.selected_count', { count })}
            </p>
            <div className="flex flex-wrap items-center gap-2">
                <Button appearance="outline" onPress={onClear} disabled={busy}>
                    {t('common.clear')}
                </Button>
                {visibleActions.map((action) => (
                    <Button
                        key={action.key}
                        variant={
                            action.tone === 'danger' ? 'danger' : 'primary'
                        }
                        appearance="outline"
                        onPress={action.onAction}
                        disabled={busy}
                    >
                        {action.icon}
                        {action.label}
                    </Button>
                ))}
            </div>
        </div>
    );
}
