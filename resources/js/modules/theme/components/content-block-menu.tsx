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

export type ContentBlockAction = 'rename' | 'duplicate' | 'delete';

type Props = {
    name: string;
    onAction: (action: ContentBlockAction) => void;
    children: ReactNode;
};

const items = [
    { action: 'rename', label: 'theme.ui.rename_menu', icon: Pencil },
    { action: 'duplicate', label: 'theme.ui.duplicate_menu', icon: Copy },
] as const;

/**
 * One row of the content block list. A right-click opens the context menu. The "⋯" button opens the same actions
 * for keyboard and touch users.
 */
export function ContentBlockMenu({ name, onAction, children }: Props) {
    const t = useTranslations();

    return (
        <div className="flex min-w-0 items-center gap-1">
            <ContextMenu>
                <ContextMenuTrigger className="flex min-w-0 flex-1 flex-col">
                    {children}
                </ContextMenuTrigger>
                <ContextMenuContent>
                    {items.map(({ action, label, icon: Icon }) => (
                        <ContextMenuItem
                            key={action}
                            onClick={() => onAction(action)}
                        >
                            <Icon />
                            {t(label)}
                        </ContextMenuItem>
                    ))}
                    <ContextMenuSeparator />
                    <ContextMenuItem
                        variant="destructive"
                        onClick={() => onAction('delete')}
                    >
                        <Trash2 />
                        {t('common.delete')}
                    </ContextMenuItem>
                </ContextMenuContent>
            </ContextMenu>
            <DropdownMenu>
                <Button
                    variant="primary"
                    appearance="outline"
                    iconOnly
                    size="sm"
                    aria-label={t('theme.ui.actions_for', { name })}
                    className="shrink-0"
                >
                    <MoreHorizontal className="size-4" />
                </Button>
                <DropdownMenuContent
                    placement="bottom end"
                    className="border p-1"
                >
                    {items.map(({ action, label, icon: Icon }) => (
                        <DropdownMenuItem
                            key={action}
                            onAction={() => onAction(action)}
                        >
                            <Icon className="size-4" />
                            {t(label)}
                        </DropdownMenuItem>
                    ))}
                    <DropdownMenuSeparator className="my-1" />
                    <DropdownMenuItem
                        className="text-error-500 focus:text-error-500"
                        onAction={() => onAction('delete')}
                    >
                        <Trash2 className="size-4" />
                        {t('common.delete')}
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
        </div>
    );
}
