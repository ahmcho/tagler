import { router } from '@inertiajs/react';
import { CircleOff, ExternalLink, Globe, Pencil, Trash2 } from 'lucide-react';
import type {
    ResourceActionOptions,
    ResourceRowAction,
} from '@/components/resource/types';
import type { TranslateFn } from '@/hooks/use-translations';
import type { ContentStatus } from '@/modules/pages/components/content-form-fields';
import { destroy, edit, publish, unpublish, viewOnline } from '@/routes/posts';

export type PostRecord = {
    id: number;
    title: string | null;
    /** The address of the post in the default locale, or null when it has no default-locale translation. */
    public_url: string | null;
    status: ContentStatus;
    is_live: boolean;
    locales: string[];
    author: string | null;
    series: string | null;
    series_position: number | null;
    view_count: number;
    publish_date: string | null;
    updated_at: string | null;
    can: {
        update: boolean;
        delete: boolean;
        publish: boolean;
    };
};

/** Sends a POST for a row and closes the confirm dialog when the request ends, even on failure. */
function postAction(url: (id: number) => string) {
    return (target: PostRecord, options: ResourceActionOptions) =>
        router.post(
            url(target.id),
            {},
            { preserveScroll: true, onFinish: options.onFinish },
        );
}

export function postRowActions(
    post: PostRecord,
    t: TranslateFn,
): ResourceRowAction<PostRecord>[] {
    return [
        ...(post.public_url
            ? [
                  {
                      key: 'view-online',
                      label: t('common.view_online'),
                      icon: <ExternalLink className="size-4" />,
                      tone: 'primary' as const,
                      onAction: () =>
                          window.open(
                              viewOnline.url(post.id),
                              '_blank',
                              'noopener,noreferrer',
                          ),
                  },
              ]
            : []),
        ...(post.can.update
            ? [
                  {
                      key: 'edit',
                      label: t('common.edit'),
                      icon: <Pencil className="size-4" />,
                      tone: 'success' as const,
                      onAction: () => router.visit(edit.url(post.id)),
                  },
              ]
            : []),
        ...(post.can.publish
            ? [
                  post.status === 'draft'
                      ? {
                            key: 'publish',
                            label: t('common.publish'),
                            icon: <Globe className="size-4" />,
                            tone: 'primary' as const,
                            onAction: postAction((id) => publish.url(id)),
                        }
                      : {
                            key: 'unpublish',
                            label: t('common.unpublish'),
                            icon: <CircleOff className="size-4" />,
                            tone: 'warning' as const,
                            onAction: postAction((id) => unpublish.url(id)),
                        },
              ]
            : []),
        ...(post.can.delete
            ? [
                  {
                      key: 'delete',
                      label: t('common.delete'),
                      icon: <Trash2 className="size-4" />,
                      tone: 'danger' as const,
                      confirm: {
                          title: t('posts.delete_title'),
                          description: (target: PostRecord) =>
                              t('posts.delete_description', {
                                  title: target.title ?? '',
                              }),
                          confirmLabel: t('common.delete'),
                          icon: <Trash2 />,
                          tone: 'danger' as const,
                      },
                      onAction: (
                          target: PostRecord,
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
