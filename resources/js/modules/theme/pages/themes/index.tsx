import { router, usePage } from '@inertiajs/react';
import {
    Check,
    Copy,
    Download,
    Eye,
    FileCode,
    Palette,
    Settings2,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import type { DataTableColumn } from '@/components/data-table';
import { ResourceIndexContent } from '@/components/resource/resource-index-content';
import { ResourcePage } from '@/components/resource/resource-page';
import type { ResourceRowAction } from '@/components/resource/types';
import {
    Alert,
    AlertContent,
    AlertIndicator,
    AlertTitle,
} from '@/components/tailgrids/core/alert';
import { Badge } from '@/components/tailgrids/core/badge';
import { useAbility } from '@/hooks/use-ability';
import { translate, useTranslations } from '@/hooks/use-translations';
import type { TranslateFn, Translations } from '@/hooks/use-translations';
import {
    activate,
    destroy,
    exportMethod,
    index,
    preview,
    settings,
} from '@/routes/themes';
import { index as sources } from '@/routes/themes/sources';
import { ThemeDuplicateDialog } from '../../components/theme-duplicate-dialog';
import { ThemeImportButton } from '../../components/theme-import-button';

type ThemeRecord = {
    slug: string;
    name: string;
    version: string;
    description: string | null;
    author: string | null;
    templates: string[];
    active: boolean;
};

type Props = {
    themes: ThemeRecord[];
    translations: Translations;
};

const columns = (t: TranslateFn): DataTableColumn<ThemeRecord>[] => [
    {
        key: 'name',
        header: t('common.name'),
        cell: (theme) => (
            <span className="flex flex-col">
                <span className="font-medium">{theme.name}</span>
                <span className="text-xs text-title-50">{theme.slug}</span>
            </span>
        ),
    },
    {
        key: 'version',
        header: t('themes.version'),
        accessor: 'version',
    },
    {
        key: 'templates',
        header: t('themes.templates'),
        cell: (theme) => theme.templates.join(', '),
    },
    {
        key: 'status',
        header: t('common.status'),
        cell: (theme) =>
            theme.active ? (
                <Badge
                    color="success"
                    prefixIcon={<Check className="size-3" />}
                >
                    {t('common.status_active')}
                </Badge>
            ) : (
                t('common.status_inactive')
            ),
    },
];

function activateAction(t: TranslateFn): ResourceRowAction<ThemeRecord> {
    return {
        key: 'activate',
        label: t('common.activate'),
        icon: <Palette className="size-4" />,
        tone: 'primary',
        confirm: {
            title: t('themes.activate_title'),
            description: (target) =>
                t('themes.activate_description', { name: target.name }),
            confirmLabel: t('common.activate'),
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

function settingsAction(t: TranslateFn): ResourceRowAction<ThemeRecord> {
    return {
        key: 'settings',
        label: t('common.settings'),
        icon: <Settings2 className="size-4" />,
        onAction: (target) => router.visit(settings.url(target.slug)),
    };
}

function sourcesAction(
    t: TranslateFn,
    type: string,
): ResourceRowAction<ThemeRecord> {
    return {
        key: 'sources',
        label: t('themes.edit_sources'),
        icon: <FileCode className="size-4" />,
        onAction: (target) =>
            router.visit(sources.url({ slug: target.slug, type })),
    };
}

function previewAction(t: TranslateFn): ResourceRowAction<ThemeRecord> {
    return {
        key: 'preview',
        label: t('common.preview'),
        icon: <Eye className="size-4" />,
        onAction: (target) =>
            window.open(preview.url(target.slug), '_blank', 'noopener'),
    };
}

function exportAction(t: TranslateFn): ResourceRowAction<ThemeRecord> {
    return {
        key: 'export',
        label: t('themes.export'),
        icon: <Download className="size-4" />,
        onAction: (target) => {
            window.location.href = exportMethod.url(target.slug);
        },
    };
}

function duplicateAction(
    t: TranslateFn,
    open: (theme: ThemeRecord) => void,
): ResourceRowAction<ThemeRecord> {
    return {
        key: 'duplicate',
        label: t('common.duplicate'),
        icon: <Copy className="size-4" />,
        onAction: open,
    };
}

function deleteAction(t: TranslateFn): ResourceRowAction<ThemeRecord> {
    return {
        key: 'delete',
        label: t('common.delete'),
        icon: <Trash2 className="size-4" />,
        tone: 'danger',
        confirm: {
            title: t('themes.delete_title'),
            description: (target) =>
                t('themes.delete_description', { name: target.name }),
            confirmLabel: t('common.delete'),
            icon: <Trash2 />,
            tone: 'danger',
        },
        onAction: (target, { onFinish }) =>
            router.delete(destroy.url(target.slug), {
                preserveScroll: true,
                onFinish,
            }),
    };
}

export default function Index({ themes }: Props) {
    const ability = useAbility();
    const t = useTranslations();
    const [duplicating, setDuplicating] = useState<ThemeRecord | null>(null);
    const deleteError = usePage<{
        errors: Record<string, string | undefined>;
    }>().props.errors.delete;
    const sourceType = [
        'layout',
        'partial',
        'template',
        'content',
        'asset',
    ].find((type) =>
        ability(type === 'content' ? 'themes.content' : `themes.${type}s`),
    );

    return (
        <ResourcePage
            title={t('themes.title')}
            actions={ability('themes.import') ? <ThemeImportButton /> : null}
        >
            {deleteError && (
                <Alert status="error" className="max-w-none">
                    <AlertIndicator />
                    <AlertContent>
                        <AlertTitle>{deleteError}</AlertTitle>
                    </AlertContent>
                </Alert>
            )}
            <ResourceIndexContent<ThemeRecord>
                caption={t('themes.title')}
                indexUrl={index.url()}
                dataKey="themes"
                query={{}}
                pagination={{
                    currentPage: 1,
                    lastPage: 1,
                    total: themes.length,
                }}
                rows={themes}
                columns={columns(t)}
                getRowId={(theme) => theme.slug}
                emptyState={t('themes.empty')}
                rowActions={(theme) => [
                    ...(ability('themes.index') ? [previewAction(t)] : []),
                    ...(sourceType ? [sourcesAction(t, sourceType)] : []),
                    ...(ability('themes.update') ? [settingsAction(t)] : []),
                    ...(ability('themes.activate') && !theme.active
                        ? [activateAction(t)]
                        : []),
                    ...(ability('themes.export') ? [exportAction(t)] : []),
                    ...(ability('themes.duplicate')
                        ? [duplicateAction(t, setDuplicating)]
                        : []),
                    ...(ability('themes.delete') && !theme.active
                        ? [deleteAction(t)]
                        : []),
                ]}
            />
            {duplicating && (
                <ThemeDuplicateDialog
                    theme={duplicating}
                    onClose={() => setDuplicating(null)}
                />
            )}
        </ResourcePage>
    );
}

Index.layout = (page: Props) => ({
    breadcrumbs: [
        {
            title: translate(page.translations, 'themes.title'),
            href: index.url(),
            icon: <Palette />,
        },
    ],
});
