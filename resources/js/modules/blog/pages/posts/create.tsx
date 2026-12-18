import { useForm } from '@inertiajs/react';
import { Newspaper } from 'lucide-react';
import { ResourceCreateContent } from '@/components/resource/resource-create-content';
import { translate, useTranslations } from '@/hooks/use-translations';
import type { Translations } from '@/hooks/use-translations';
import { PostFields, postFormData } from '@/modules/blog/components/post-form';
import type {
    PostFormData,
    PostFormProps,
} from '@/modules/blog/components/post-form';
import { create, index, store } from '@/routes/posts';

export default function Create(props: PostFormProps) {
    const t = useTranslations();
    const form = useForm<PostFormData>(postFormData(props.model));

    return (
        <ResourceCreateContent
            pageTitle={t('posts.new')}
            model={props.model}
            form={form}
            storeUrl={store.url()}
            updateUrl={null}
            titles={{ create: t('posts.new'), edit: t('posts.edit') }}
            backHref={index.url()}
        >
            <PostFields form={form} {...props} />
        </ResourceCreateContent>
    );
}

Create.layout = (page: { translations: Translations }) => ({
    breadcrumbs: [
        {
            title: translate(page.translations, 'posts.title'),
            href: index.url(),
            icon: <Newspaper />,
        },
        {
            title: translate(page.translations, 'posts.new'),
            href: create.url(),
        },
    ],
});
