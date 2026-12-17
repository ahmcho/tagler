import { useForm } from '@inertiajs/react';
import { Newspaper } from 'lucide-react';
import { ResourceCreateContent } from '@/components/resource/resource-create-content';
import { useTranslations } from '@/hooks/use-translations';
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
            pageTitle="New post"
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

Create.layout = {
    breadcrumbs: [
        { title: 'Posts', href: index.url(), icon: <Newspaper /> },
        { title: 'New post', href: create.url() },
    ],
};
