import { useForm } from '@inertiajs/react';
import { ShieldCheck } from 'lucide-react';
import { ResourceCreateContent } from '@/components/resource/resource-create-content';
import { translate, useTranslations } from '@/hooks/use-translations';
import type { Translations } from '@/hooks/use-translations';
import type {
    RoleFormData,
    SelectedPermission,
} from '@/modules/auth/components/role-form';
import { RoleFields } from '@/modules/auth/components/role-form';
import { create, index, store } from '@/routes/roles';

type Props = {
    permissions: SelectedPermission[];
    model: {
        id: null;
        name: string | null;
        permissions: SelectedPermission[];
    };
};

export default function Create({ model, permissions }: Props) {
    const t = useTranslations();
    const form = useForm<RoleFormData>({
        name: model.name ?? '',
        permissions: model.permissions.map((permission) => permission.id),
    });

    return (
        <ResourceCreateContent
            pageTitle={t('roles.new')}
            model={model}
            form={form}
            storeUrl={store.url()}
            updateUrl={null}
            titles={{ create: t('roles.new'), edit: t('roles.edit') }}
            backHref={index.url()}
        >
            <RoleFields form={form} permissions={permissions} />
        </ResourceCreateContent>
    );
}

Create.layout = (page: { translations: Translations }) => ({
    breadcrumbs: [
        {
            title: translate(page.translations, 'roles.title'),
            href: index.url(),
            icon: <ShieldCheck />,
        },
        {
            title: translate(page.translations, 'roles.new'),
            href: create.url(),
        },
    ],
});
