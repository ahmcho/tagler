import { useForm } from '@inertiajs/react';
import { Users } from 'lucide-react';
import { ResourceEditContent } from '@/components/resource/resource-edit-content';
import { translate, useTranslations } from '@/hooks/use-translations';
import type { Translations } from '@/hooks/use-translations';
import type {
    RoleOption,
    UserFormData,
} from '@/modules/auth/components/user-form';
import { UserFields } from '@/modules/auth/components/user-form';
import { edit, index, update } from '@/routes/users';
import type { ModelStatusEnum } from '@/types/generated';

type Props = {
    model: {
        id: number;
        name: string;
        email: string;
        status: ModelStatusEnum;
        roles: RoleOption[];
    };
    roles: RoleOption[];
};

export default function Edit({ model, roles }: Props) {
    const t = useTranslations();
    const form = useForm<UserFormData>({
        name: model.name,
        email: model.email,
        status: model.status,
        password: '',
        password_confirmation: '',
        roles: model.roles.map((role) => role.id),
    });

    return (
        <ResourceEditContent
            pageTitle={t('users.edit_named', { name: model.name })}
            model={model}
            form={form}
            storeUrl={null}
            updateUrl={update.url(model.id)}
            titles={{ create: t('users.new'), edit: t('users.edit') }}
            backHref={index.url()}
            submitOptions={{
                onFinish: () => form.reset('password', 'password_confirmation'),
            }}
        >
            {({ isCreating }) => (
                <UserFields form={form} roles={roles} isCreating={isCreating} />
            )}
        </ResourceEditContent>
    );
}

Edit.layout = (page: Props & { translations: Translations }) => ({
    breadcrumbs: [
        {
            title: translate(page.translations, 'users.title'),
            href: index.url(),
            icon: <Users />,
        },
        {
            title: translate(page.translations, 'users.edit_named', {
                name: page.model.name,
            }),
            href: edit.url(page.model.id),
        },
    ],
});
