import { Link, router, usePage } from '@inertiajs/react';
import {
    ChevronRight,
    Contact,
    FileText,
    History,
    Images,
    KeyRound,
    LayoutGrid,
    Folder,
    Library,
    List,
    Newspaper,
    Palette,
    ShieldCheck,
    Tags,
    Users,
    Bell,
} from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { BrandMark } from '@/components/brand-mark';
import {
    Sidebar,
    SidebarContent,
    SidebarGroup,
    SidebarGroupContent,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarMenuSub,
    SidebarMenuSubItem,
} from '@/components/tailgrids/core/sidebar';
import { useAbility } from '@/hooks/use-ability';
import { useTranslations } from '@/hooks/use-translations';
import { dashboard } from '@/routes';
import { index as activityLogsIndex } from '@/routes/activity-logs';
import { index as categoriesIndex } from '@/routes/categories';
import { index as mediaIndex } from '@/routes/media';
import { index as notificationsIndex } from '@/routes/notifications';
import { index as pagesIndex } from '@/routes/pages';
import { index as permissionsIndex } from '@/routes/permissions';
import { index as postsIndex } from '@/routes/posts';
import { index as rolesIndex } from '@/routes/roles';
import { index as seriesIndex } from '@/routes/series';
import { index as subscribersIndex } from '@/routes/subscribers';
import { index as tagsIndex } from '@/routes/tags';
import { index as themesIndex } from '@/routes/themes';
import { index as usersIndex } from '@/routes/users';
import { cn } from '@/utils/cn';

type NavigationItem = {
    /** A translation key. The sidebar shows its text. */
    label: string;
    href: string;
    icon: ReactNode;
    end?: boolean;
    ability?: string;
};

/** A parent row that opens a nested menu. It shows when the user may open at least one child. */
type NavigationParent = {
    label: string;
    icon: ReactNode;
    children: NavigationItem[];
};

type NavigationEntry = NavigationItem | NavigationParent;

type NavigationGroup = {
    label: string;
    items: NavigationEntry[];
};

const isParent = (entry: NavigationEntry): entry is NavigationParent =>
    'children' in entry;

/** Functions, because the URLs follow the backend path of the current page. */
const ungroupedItems = (): NavigationItem[] => [
    {
        label: 'common.nav.dashboard',
        href: dashboard().url,
        icon: <LayoutGrid />,
        end: true,
    },
];

const navigationGroups = (): NavigationGroup[] => [
    {
        label: 'common.nav.content',
        items: [
            {
                label: 'pages.title',
                href: pagesIndex.url(),
                icon: <FileText />,
                ability: 'pages.index',
            },
            {
                label: 'posts.title',
                icon: <Newspaper />,
                children: [
                    {
                        label: 'posts.all',
                        href: postsIndex.url(),
                        icon: <List />,
                        ability: 'blog.index',
                    },
                    {
                        label: 'series.title',
                        href: seriesIndex.url(),
                        icon: <Library />,
                        ability: 'series.index',
                    },
                    {
                        label: 'categories.title',
                        href: categoriesIndex.url(),
                        icon: <Folder />,
                        ability: 'categories.index',
                    },
                    {
                        label: 'tags.title',
                        href: tagsIndex.url(),
                        icon: <Tags />,
                        ability: 'tags.index',
                    },
                ],
            },
            {
                label: 'media.title',
                href: mediaIndex.url(),
                icon: <Images />,
                ability: 'media.index',
            },
            {
                label: 'notifications.title',
                href: notificationsIndex.url(),
                icon: <Bell />,
                ability: 'notifications.index',
            },
            {
                label: 'subscribers.title',
                href: subscribersIndex.url(),
                icon: <Contact />,
                ability: 'subscribers.index',
            },
        ],
    },
    {
        label: 'common.nav.appearance',
        items: [
            {
                label: 'themes.title',
                href: themesIndex.url(),
                icon: <Palette />,
                ability: 'themes.index',
            },
        ],
    },
    {
        label: 'common.nav.rbac',
        items: [
            {
                label: 'roles.title',
                href: rolesIndex.url(),
                icon: <ShieldCheck />,
                ability: 'roles.index',
            },
            {
                label: 'permissions.title',
                href: permissionsIndex.url(),
                icon: <KeyRound />,
                ability: 'permissions.index',
            },
        ],
    },
    {
        label: 'common.nav.system',
        items: [
            {
                label: 'users.title',
                href: usersIndex.url(),
                icon: <Users />,
                ability: 'users.index',
            },
            {
                label: 'activity_logs.title',
                href: activityLogsIndex.url(),
                icon: <History />,
                ability: 'activity-logs.index',
            },
        ],
    },
];

const activeItemClassName =
    'data-[active=true]:bg-primary-500 data-[active=true]:text-white data-[active=true]:hover:bg-primary-500 data-[active=true]:hover:text-white';

const activeSubItemClassName = `${activeItemClassName} data-[active=true]:[&>svg]:text-white`;

/** Base classes of the TailGrids sub-button. The sub-item is an Inertia Link, so it does not use SidebarMenuSubButton. */
const subButtonClassName =
    'flex h-7 min-w-0 -translate-x-px items-center gap-2 overflow-hidden rounded-md px-2 text-text-100 ring-primary-500 outline-none hover:bg-background-soft-50 hover:text-text-100 focus-visible:ring-2 active:bg-background-soft-50 active:text-text-100 disabled:pointer-events-none disabled:opacity-50 aria-disabled:pointer-events-none aria-disabled:opacity-50 data-[active=true]:bg-primary-50/10 data-[active=true]:text-primary-500 [&>span:last-child]:truncate [&>svg]:size-4 [&>svg]:shrink-0 [&>svg]:text-text-100/70';

export function AppSidebar({ icon }: { icon: string }) {
    const pathname = usePage().url.split('?')[0];
    const ability = useAbility();
    const t = useTranslations();

    const isAllowed = (item: NavigationItem): boolean =>
        item.ability === undefined || ability(item.ability);

    const isActive = (item: NavigationItem): boolean =>
        item.end ? pathname === item.href : pathname.startsWith(item.href);

    const visibleUngroupedItems = ungroupedItems()
        .filter(isAllowed)
        .map((item) => ({ ...item, label: t(item.label) }));
    const visibleGroups = navigationGroups()
        .map((group) => ({
            ...group,
            label: t(group.label),
            items: group.items
                .map((entry) =>
                    isParent(entry)
                        ? {
                              ...entry,
                              label: t(entry.label),
                              children: entry.children
                                  .filter(isAllowed)
                                  .map((child) => ({
                                      ...child,
                                      label: t(child.label),
                                  })),
                          }
                        : { ...entry, label: t(entry.label) },
                )
                .filter((entry) =>
                    isParent(entry)
                        ? entry.children.length > 0
                        : isAllowed(entry),
                ),
        }))
        .filter((group) => group.items.length > 0);

    return (
        <Sidebar collapsible="icon">
            <SidebarHeader className="px-4 py-5 group-data-[collapsible=icon]:px-2">
                <BrandMark className="group-data-[collapsible=icon]:hidden" />
                <img
                    src={icon}
                    alt=""
                    className="hidden size-8 group-data-[collapsible=icon]:block"
                />
            </SidebarHeader>

            <SidebarContent className="px-3 group-data-[collapsible=icon]:px-2">
                {visibleUngroupedItems.length > 0 && (
                    <SidebarGroup>
                        <SidebarGroupContent>
                            <SidebarMenu>
                                {visibleUngroupedItems.map((item) => (
                                    <SidebarMenuItem key={item.href}>
                                        <SidebarMenuButton
                                            isActive={isActive(item)}
                                            aria-label={item.label}
                                            tooltip={item.label}
                                            className={activeItemClassName}
                                            onPress={() =>
                                                router.visit(item.href)
                                            }
                                        >
                                            {item.icon}
                                            <span className="group-data-[collapsible=icon]:hidden">
                                                {item.label}
                                            </span>
                                        </SidebarMenuButton>
                                    </SidebarMenuItem>
                                ))}
                            </SidebarMenu>
                        </SidebarGroupContent>
                    </SidebarGroup>
                )}

                {visibleGroups.map((group) => (
                    <SidebarGroup key={group.label}>
                        <SidebarGroupLabel>{group.label}</SidebarGroupLabel>
                        <SidebarGroupContent>
                            <SidebarMenuSub className="group-data-[collapsible=icon]:ml-0 group-data-[collapsible=icon]:block group-data-[collapsible=icon]:border-l-0 group-data-[collapsible=icon]:px-0">
                                {group.items.map((entry) =>
                                    isParent(entry) ? (
                                        <NavigationParentItem
                                            key={entry.label}
                                            parent={entry}
                                            isActive={isActive}
                                        />
                                    ) : (
                                        <NavigationLink
                                            key={entry.href}
                                            item={entry}
                                            isActive={isActive(entry)}
                                        />
                                    ),
                                )}
                            </SidebarMenuSub>
                        </SidebarGroupContent>
                    </SidebarGroup>
                ))}
            </SidebarContent>
        </Sidebar>
    );
}

function NavigationLink({
    item,
    isActive,
}: {
    item: NavigationItem;
    isActive: boolean;
}) {
    return (
        <SidebarMenuSubItem>
            <Link
                href={item.href}
                prefetch="hover"
                data-sidebar="menu-sub-button"
                data-active={isActive}
                aria-label={item.label}
                title={item.label}
                className={cn(
                    subButtonClassName,
                    'group-data-[collapsible=icon]:justify-center group-data-[collapsible=icon]:px-0',
                    activeSubItemClassName,
                )}
            >
                {item.icon}
                <span className="group-data-[collapsible=icon]:hidden">
                    {item.label}
                </span>
            </Link>
        </SidebarMenuSubItem>
    );
}

/** A row with a chevron that opens its child links. It starts open when the current page is one of them. */
function NavigationParentItem({
    parent,
    isActive,
}: {
    parent: NavigationParent;
    isActive: (item: NavigationItem) => boolean;
}) {
    const hasActiveChild = parent.children.some(isActive);
    const [open, setOpen] = useState(hasActiveChild);

    return (
        <SidebarMenuSubItem>
            <button
                type="button"
                aria-expanded={open}
                aria-label={parent.label}
                title={parent.label}
                onClick={() => setOpen((current) => !current)}
                className={cn(
                    subButtonClassName,
                    'w-full cursor-pointer group-data-[collapsible=icon]:justify-center group-data-[collapsible=icon]:px-0',
                    hasActiveChild && !open && 'text-primary-500',
                )}
            >
                {parent.icon}
                <span className="flex-1 text-left group-data-[collapsible=icon]:hidden">
                    {parent.label}
                </span>
                <ChevronRight
                    aria-hidden
                    className={cn(
                        'transition-transform group-data-[collapsible=icon]:hidden',
                        open && 'rotate-90',
                    )}
                />
            </button>
            {open && (
                <ul className="mt-1 ml-3.5 flex flex-col gap-1 border-l border-base-200 pl-2 group-data-[collapsible=icon]:ml-0 group-data-[collapsible=icon]:border-l-0 group-data-[collapsible=icon]:pl-0">
                    {parent.children.map((child) => (
                        <NavigationLink
                            key={child.href}
                            item={child}
                            isActive={isActive(child)}
                        />
                    ))}
                </ul>
            )}
        </SidebarMenuSubItem>
    );
}
