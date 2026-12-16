import { router } from '@inertiajs/react';
import { Check, Eye, FileCode, Palette, Settings2 } from 'lucide-react';
import type { DataTableColumn } from '@/components/data-table';
import { ResourceIndexContent } from '@/components/resource/resource-index-content';
import { ResourcePage } from '@/components/resource/resource-page';
import type { ResourceRowAction } from '@/components/resource/types';
import { Badge } from '@/components/tailgrids/core/badge';
import { useAbility } from '@/hooks/use-ability';
import { activate, index, preview, settings } from '@/routes/themes';
import { index as sources } from '@/routes/themes/sources';

type ThemeRecord = {
    slug: string;
    name: string;
    version: string;
    description: string | null;
    author: string | null;
    templates: string[];
    active: boolean;
    has_settings: boolean;
};

type Props = {
    themes: ThemeRecord[];
};

const columns: DataTableColumn<ThemeRecord>[] = [
    {
        key: 'name',
        header: 'Name',
        cell: (theme) => (
            <span className="flex flex-col">
                <span className="font-medium">{theme.name}</span>
                <span className="text-xs text-title-50">{theme.slug}</span>
            </span>
        ),
    },
    {
        key: 'version',
        header: 'Version',
        accessor: 'version',
    },
    {
        key: 'templates',
        header: 'Templates',
        cell: (theme) => theme.templates.join(', '),
    },
    {
        key: 'status',
        header: 'Status',
        cell: (theme) =>
            theme.active ? (
                <Badge
                    color="success"
                    prefixIcon={<Check className="size-3" />}
                >
                    Active
                </Badge>
            ) : (
                'Inactive'
            ),
    },
];

function activateAction(): ResourceRowAction<ThemeRecord> {
    return {
        key: 'activate',
        label: 'Activate',
        icon: <Palette className="size-4" />,
        tone: 'primary',
        confirm: {
            title: 'Activate theme',
            description: (target) =>
                `Make "${target.name}" the theme of the public site? The homepage changes at once.`,
            confirmLabel: 'Activate',
            icon: <Palette className="size-4" />,
        },
        onAction: (target, { onFinish }) =>
            router.post(
                activate.url(target.slug),
                {},
                { preserveScroll: true, onFinish },
            ),
    };
}

function settingsAction(): ResourceRowAction<ThemeRecord> {
    return {
        key: 'settings',
        label: 'Settings',
        icon: <Settings2 className="size-4" />,
        onAction: (target) => router.visit(settings.url(target.slug)),
    };
}

function sourcesAction(type: string): ResourceRowAction<ThemeRecord> {
    return {
        key: 'sources',
        label: 'Edit sources',
        icon: <FileCode className="size-4" />,
        onAction: (target) =>
            router.visit(sources.url({ slug: target.slug, type })),
    };
}

function previewAction(): ResourceRowAction<ThemeRecord> {
    return {
        key: 'preview',
        label: 'Preview',
        icon: <Eye className="size-4" />,
        onAction: (target) =>
            window.open(
                preview.url([target.slug, target.templates[0] ?? 'home']),
                '_blank',
                'noopener',
            ),
    };
}

export default function Index({ themes }: Props) {
    const ability = useAbility();
    const sourceType = ['layout', 'partial', 'template', 'content'].find(
        (type) =>
            ability(type === 'content' ? 'themes.content' : `themes.${type}s`),
    );

    return (
        <ResourcePage title="Themes">
            <ResourceIndexContent<ThemeRecord>
                caption="Themes"
                indexUrl={index.url()}
                dataKey="themes"
                query={{}}
                pagination={{
                    currentPage: 1,
                    lastPage: 1,
                    total: themes.length,
                }}
                rows={themes}
                columns={columns}
                getRowId={(theme) => theme.slug}
                emptyState="No themes are installed."
                rowActions={(theme) => [
                    ...(ability('themes.index') && theme.templates.length > 0
                        ? [previewAction()]
                        : []),
                    ...(sourceType ? [sourcesAction(sourceType)] : []),
                    ...(ability('themes.update') && theme.has_settings
                        ? [settingsAction()]
                        : []),
                    ...(ability('themes.activate') && !theme.active
                        ? [activateAction()]
                        : []),
                ]}
            />
        </ResourcePage>
    );
}

Index.layout = {
    breadcrumbs: [
        {
            title: 'Themes',
            href: index.url(),
            icon: <Palette />,
        },
    ],
};
