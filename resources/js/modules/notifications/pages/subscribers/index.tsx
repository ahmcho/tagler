import { router } from '@inertiajs/react';
import { Contact, Pencil, Plus, Send, Trash2 } from 'lucide-react';
import type { DataTableColumn } from '@/components/data-table';
import { ResourceIndexContent } from '@/components/resource/resource-index-content';
import { ResourcePage } from '@/components/resource/resource-page';
import type {
    ResourceActionOptions,
    ResourceQuery,
    ResourceRowAction,
} from '@/components/resource/types';
import { Button } from '@/components/tailgrids/core/button';
import { useAbility } from '@/hooks/use-ability';
import { translate, useTranslations } from '@/hooks/use-translations';
import type { TranslateFn, Translations } from '@/hooks/use-translations';
import { SubscriberStatusBadge } from '@/modules/notifications/components/subscriber-status-badge';
import type { ContentLocaleOption } from '@/modules/pages/components/content-form-fields';
import { LocaleFlag } from '@/modules/pages/components/locale-flag';
import { create as createNotification } from '@/routes/notifications';
import { create, destroy, edit, index } from '@/routes/subscribers';
import { SubscriberSourceEnum, SubscriberStatusEnum } from '@/types/generated';

type SubscriberRecord = {
    id: number;
    email: string | null;
    name: string | null;
    locale: string;
    source: SubscriberSourceEnum;
    status: SubscriberStatusEnum;
    email_confirmed: boolean;
    browsers_count: number;
    created_at: string | null;
    can: { update: boolean; delete: boolean };
};

type Props = {
    subscribers: {
        data: SubscriberRecord[];
        current_page: number;
        last_page: number;
        total: number;
    };
    filters: ResourceQuery;
    locales: ContentLocaleOption[];
};

const nameOf = (subscriber: SubscriberRecord, t: TranslateFn): string =>
    subscriber.email ?? `${t('subscribers.anonymous')} #${subscriber.id}`;

function rowActions(
    subscriber: SubscriberRecord,
    t: TranslateFn,
): ResourceRowAction<SubscriberRecord>[] {
    return [
        ...(subscriber.can.update
            ? [
                  {
                      key: 'edit',
                      label: t('common.edit'),
                      icon: <Pencil className="size-4" />,
                      onAction: () => router.visit(edit.url(subscriber.id)),
                  },
              ]
            : []),
        ...(subscriber.can.delete
            ? [
                  {
                      key: 'delete',
                      label: t('common.delete'),
                      icon: <Trash2 className="size-4" />,
                      tone: 'danger' as const,
                      confirm: {
                          title: t('subscribers.delete_title'),
                          description: (target: SubscriberRecord) =>
                              t('subscribers.delete_description', {
                                  name: nameOf(target, t),
                              }),
                          confirmLabel: t('common.delete'),
                          icon: <Trash2 />,
                          tone: 'danger' as const,
                      },
                      onAction: (
                          target: SubscriberRecord,
                          options: ResourceActionOptions,
                      ) =>
                          router.delete(destroy.url(target.id), {
                              preserveScroll: true,
                              onFinish: options.onFinish,
                          }),
                  },
              ]
            : []),
    ];
}

export default function Index({ subscribers, filters, locales }: Props) {
    const t = useTranslations();
    const ability = useAbility();
    const localeByCode = new Map(
        locales.map((locale) => [locale.code, locale]),
    );
    const columns: DataTableColumn<SubscriberRecord>[] = [
        {
            key: 'email',
            header: t('subscribers.email'),
            sortable: true,
            cell: (row) => (
                <span className="flex flex-col">
                    <span>{nameOf(row, t)}</span>
                    {row.email !== null &&
                        !row.email_confirmed &&
                        row.status === SubscriberStatusEnum.Active && (
                            <span className="text-xs text-text-100">
                                {t('subscribers.email_not_confirmed')}
                            </span>
                        )}
                </span>
            ),
        },
        { key: 'name', header: t('subscribers.name'), accessor: 'name' },
        {
            key: 'locale',
            header: t('subscribers.language'),
            cell: (row) => (
                <LocaleFlag
                    country={localeByCode.get(row.locale)?.country ?? null}
                    label={localeByCode.get(row.locale)?.name ?? row.locale}
                />
            ),
        },
        {
            key: 'status',
            header: t('common.status'),
            cell: (row) => <SubscriberStatusBadge status={row.status} />,
        },
        {
            key: 'browsers_count',
            header: t('subscribers.browsers'),
            cell: (row) => row.browsers_count,
        },
        {
            key: 'source',
            header: t('subscribers.source'),
            cell: (row) => t(`subscribers.sources.${row.source}`),
        },
        {
            key: 'created_at',
            header: t('common.created_at'),
            cell: (row) => row.created_at,
            sortable: true,
        },
    ];

    return (
        <ResourcePage
            title={t('subscribers.title')}
            actions={
                ability('subscribers.store') ? (
                    <Button onPress={() => router.visit(create.url())}>
                        <Plus />
                        {t('subscribers.new')}
                    </Button>
                ) : undefined
            }
        >
            <ResourceIndexContent<SubscriberRecord>
                caption={t('subscribers.title')}
                indexUrl={index.url()}
                dataKey="subscribers"
                query={filters}
                pagination={{
                    currentPage: subscribers.current_page,
                    lastPage: subscribers.last_page,
                    total: subscribers.total,
                }}
                rows={subscribers.data}
                columns={columns}
                getRowId={(row) => row.id}
                emptyState={t('subscribers.empty')}
                search={{
                    name: 'search',
                    label: t('common.search'),
                    placeholder: t('subscribers.search_placeholder'),
                }}
                filters={{
                    title: t('subscribers.filter_title'),
                    description: t('subscribers.filter_description'),
                    fields: [
                        {
                            type: 'select',
                            name: 'status',
                            label: t('common.status'),
                            allLabel: t('common.all_statuses'),
                            options: Object.values(SubscriberStatusEnum).map(
                                (value) => ({
                                    value,
                                    label: t(`subscribers.statuses.${value}`),
                                }),
                            ),
                        },
                        {
                            type: 'select',
                            name: 'source',
                            label: t('subscribers.source'),
                            allLabel: t('subscribers.all_sources'),
                            options: Object.values(SubscriberSourceEnum).map(
                                (value) => ({
                                    value,
                                    label: t(`subscribers.sources.${value}`),
                                }),
                            ),
                        },
                    ],
                }}
                rowActions={(row) => rowActions(row, t)}
                bulkActions={
                    ability('notifications.store')
                        ? [
                              {
                                  key: 'notify',
                                  label: t('notifications.to_selected'),
                                  icon: <Send className="size-4" />,
                                  onAction: (ids) =>
                                      router.visit(
                                          createNotification.url({
                                              query: {
                                                  subscribers: ids.join(','),
                                              },
                                          }),
                                      ),
                              },
                          ]
                        : undefined
                }
            />
        </ResourcePage>
    );
}

Index.layout = (page: { translations: Translations }) => ({
    breadcrumbs: [
        {
            title: translate(page.translations, 'subscribers.title'),
            href: index.url(),
            icon: <Contact />,
        },
    ],
});
