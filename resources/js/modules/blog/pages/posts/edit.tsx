import { useForm } from '@inertiajs/react';
import { Newspaper } from 'lucide-react';
import { ResourceEditContent } from '@/components/resource/resource-edit-content';
import { ViewOnlineButton } from '@/components/resource/view-online-button';
import { translate, useTranslations } from '@/hooks/use-translations';
import type { Translations } from '@/hooks/use-translations';
import { PostFields, postFormData } from '@/modules/blog/components/post-form';
import type {
    PostFormData,
    PostFormProps,
    PostModel,
} from '@/modules/blog/components/post-form';
import { PreviewLinks } from '@/modules/pages/components/content-form-fields';
import {
    RevisionList,
    RevisionNotice,
} from '@/modules/pages/components/revision-history';
import type {
    LoadedRevision,
    Revision,
} from '@/modules/pages/components/revision-history';
import { edit, index, preview, update, viewOnline } from '@/routes/posts';

type Props = PostFormProps & {
    model: PostModel & { id: number };
    revisions: Revision[];
    loadedRevision: LoadedRevision;
};

/** The form is keyed by the open revision, so opening another revision remounts it with new starting values. */
export default function Edit(props: Props) {
    return <EditForm key={props.loadedRevision?.id ?? 'current'} {...props} />;
}

function EditForm({ revisions, loadedRevision, ...props }: Props) {
    const t = useTranslations();
    const form = useForm<PostFormData>(postFormData(props.model));
    const editUrl = edit.url(props.model.id);

    return (
        <ResourceEditContent
            pageTitle={t('posts.edit_named', { title: titleOf(props) })}
            footerStart={
                props.model.translations[props.defaultLocale]?.slug ? (
                    <ViewOnlineButton url={viewOnline.url(props.model.id)} />
                ) : null
            }
            model={props.model}
            form={form}
            storeUrl={null}
            updateUrl={update.url(props.model.id)}
            titles={{ create: t('posts.new'), edit: t('posts.edit') }}
            backHref={index.url()}
        >
            {loadedRevision && (
                <RevisionNotice
                    editUrl={editUrl}
                    createdAt={loadedRevision.created_at}
                />
            )}

            <PostFields
                form={form}
                {...props}
                sideExtra={
                    <>
                        {' '}
                        <PreviewLinks
                            locales={props.locales}
                            translations={props.model.translations}
                            previewUrl={(code) =>
                                preview.url([props.model.id, code])
                            }
                        />
                        <RevisionList
                            editUrl={editUrl}
                            revisions={revisions}
                            openRevisionId={loadedRevision?.id ?? null}
                        />
                    </>
                }
            />
        </ResourceEditContent>
    );
}

function titleOf(props: PostFormProps): string {
    return props.model.translations[props.defaultLocale]?.title ?? '';
}

Edit.layout = (props: Props & { translations: Translations }) => ({
    breadcrumbs: [
        {
            title: translate(props.translations, 'posts.title'),
            href: index.url(),
            icon: <Newspaper />,
        },
        {
            title: translate(props.translations, 'posts.edit_named', {
                title: titleOf(props),
            }),
            href: edit.url(props.model.id),
        },
    ],
});
