import { Copy, MoreHorizontal, Pencil, Trash2 } from 'lucide-react';
import type { ReactNode } from 'react';
import { Button } from '@/components/tailgrids/core/button';
import {
    ContextMenu,
    ContextMenuContent,
    ContextMenuItem,
    ContextMenuSeparator,
    ContextMenuTrigger,
} from '@/components/tailgrids/core/context-menu';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
} from '@/components/tailgrids/core/dropdown';
import { useTranslations } from '@/hooks/use-translations';

export type SourceAction = 'rename' | 'duplicate' | 'delete';

type Props = {
    name: string;
    onAction: (action: SourceAction) => void;
    children: ReactNode;
    /** The default layout can be duplicated, but not renamed or deleted. */
    locked?: boolean;
};

const items = [
    { action: 'rename', label: 'themes.rename_menu', icon: Pencil },
    { action: 'duplicate', label: 'themes.duplicate_menu', icon: Copy },
] as const;

/**
 * One row of a source list. A right-click opens the context menu. The "⋯" button opens the same actions for
 * keyboard and touch users.
 */
export function SourceMenu({
    name,
    onAction,
    children,
    locked = false,
}: Props) {
    const t = useTranslations();
    const actions = items.filter(
        ({ action }) => !locked || action === 'duplicate',
    );

    return (
        <div className="flex min-w-0 items-center gap-1">
            <ContextMenu>
                <ContextMenuTrigger className="flex min-w-0 flex-1 flex-col">
                    {children}
                </ContextMenuTrigger>
                <ContextMenuContent>
                    {actions.map(({ action, label, icon: Icon }) => (
                        <ContextMenuItem
                            key={action}
                            onClick={() => onAction(action)}
                        >
                            <Icon />
                            {t(label)}
                        </ContextMenuItem>
                    ))}
                    {!locked && (
                        <>
                            <ContextMenuSeparator />
                            <ContextMenuItem
                                variant="destructive"
                                onClick={() => onAction('delete')}
                            >
                                <Trash2 />
                                {t('common.delete')}
                            </ContextMenuItem>
                        </>
                    )}
                </ContextMenuContent>
            </ContextMenu>
            <DropdownMenu>
                <Button
                    variant="primary"
                    appearance="outline"
                    iconOnly
                    size="sm"
                    aria-label={t('themes.actions_for', { name })}
                    className="shrink-0"
                >
                    <MoreHorizontal className="size-4" />
                </Button>
                <DropdownMenuContent
                    placement="bottom end"
                    className="border p-1"
                >
                    {actions.map(({ action, label, icon: Icon }) => (
                        <DropdownMenuItem
                            key={action}
                            onAction={() => onAction(action)}
                        >
                            <Icon className="size-4" />
                            {t(label)}
                        </DropdownMenuItem>
                    ))}
                    {!locked && (
                        <>
                            <DropdownMenuSeparator className="my-1" />
                            <DropdownMenuItem
                                className="text-error-500 focus:text-error-500"
                                onAction={() => onAction('delete')}
                            >
                                <Trash2 className="size-4" />
                                {t('common.delete')}
                            </DropdownMenuItem>
                        </>
                    )}
                </DropdownMenuContent>
            </DropdownMenu>
        </div>
    );
}
