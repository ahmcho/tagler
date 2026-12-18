import { router } from '@inertiajs/react';
import {
    CircleOff,
    ExternalLink,
    Globe,
    Home,
    Pencil,
    Trash2,
} from 'lucide-react';
import type {
    ResourceActionOptions,
    ResourceRowAction,
} from '@/components/resource/types';
import type { TranslateFn } from '@/hooks/use-translations';
import {
    destroy,
    edit,
    homepage,
    publish,
    unpublish,
    viewOnline,
} from '@/routes/pages';

export type PageRecord = {
    id: number;
    /** The address of the page in the default locale, or null when the page has no default-locale translation. */
    public_url: string | null;
    title: string | null;
    path: string | null;
    locales: string[];
    status: 'draft' | 'published' | 'scheduled';
    is_homepage: boolean;
    is_live: boolean;
    publish_date: string | null;
    publish_time: string | null;
    updated_at: string | null;
    can: {
        update: boolean;
        delete: boolean;
        publish: boolean;
        setHomepage: boolean;
    };
};

/** Row actions for the page list. Each action passes `onFinish`, so the confirm dialog closes when the request ends, even on failure. */
export function pageRowActions(
    page: PageRecord,
    t: TranslateFn,
): ResourceRowAction<PageRecord>[] {
    return [
        ...(page.public_url
            ? [
                  {
                      key: 'view-online',
                      label: t('common.view_online'),
                      icon: <ExternalLink className="size-4" />,
                      tone: 'primary' as const,
                      onAction: () =>
                          window.open(
                              viewOnline.url(page.id),
                              '_blank',
                              'noopener,noreferrer',
                          ),
                  },
              ]
            : []),
        ...(page.can.update
            ? [
                  {
                      key: 'edit',
                      label: t('common.edit'),
                      icon: <Pencil className="size-4" />,
                      tone: 'success' as const,
                      onAction: () => router.visit(edit.url(page.id)),
                  },
              ]
            : []),
        ...(page.can.publish
            ? [
                  page.status === 'draft'
                      ? {
                            key: 'publish',
                            label: t('common.publish'),
                            icon: <Globe className="size-4" />,
                            tone: 'primary' as const,
                            onAction: (
                                target: PageRecord,
                                options: ResourceActionOptions,
                            ) =>
                                router.post(
                                    publish.url(target.id),
                                    {},
                                    {
                                        preserveScroll: true,
                                        onFinish: options.onFinish,
                                    },
                                ),
                        }
                      : {
                            key: 'unpublish',
                            label: t('common.unpublish'),
                            icon: <CircleOff className="size-4" />,
                            tone: 'warning' as const,
                            onAction: (
                                target: PageRecord,
                                options: ResourceActionOptions,
                            ) =>
                                router.post(
                                    unpublish.url(target.id),
                                    {},
                                    {
                                        preserveScroll: true,
                                        onFinish: options.onFinish,
                                    },
                                ),
                        },
              ]
            : []),
        ...(page.can.setHomepage && !page.is_homepage
            ? [
                  {
                      key: 'homepage',
                      label: t('pages.set_homepage'),
                      icon: <Home className="size-4" />,
                      tone: 'primary' as const,
                      onAction: (
                          target: PageRecord,
                          options: ResourceActionOptions,
                      ) =>
                          router.post(
                              homepage.url(target.id),
                              {},
                              {
                                  preserveScroll: true,
                                  onFinish: options.onFinish,
                              },
                          ),
                  },
              ]
            : []),
        ...(page.can.delete
            ? [
                  {
                      key: 'delete',
                      label: t('common.delete'),
                      icon: <Trash2 className="size-4" />,
                      tone: 'danger' as const,
                      confirm: {
                          title: t('pages.delete_title'),
                          description: (target: PageRecord) =>
                              t('pages.delete_description', {
                                  title: target.title ?? '',
                              }),
                          confirmLabel: t('common.delete'),
                          icon: <Trash2 />,
                          tone: 'danger' as const,
                      },
                      onAction: (
                          target: PageRecord,
                          options: ResourceActionOptions,
                      ) =>
                          router.delete(destroy.url(target.id), {
                              preserveScroll: true,
                              // Close the dialog on failure too, so the error on the list is visible.
                              onFinish: options.onFinish,
                          }),
                  },
              ]
            : []),
    ];
}
