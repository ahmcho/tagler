import { useForm } from '@inertiajs/react';
import { ShieldCheck } from 'lucide-react';
import { ResourceEditContent } from '@/components/resource/resource-edit-content';
import { translate, useTranslations } from '@/hooks/use-translations';
import type { Translations } from '@/hooks/use-translations';
import type {
    RoleFormData,
    SelectedPermission,
} from '@/modules/auth/components/role-form';
import { RoleFields } from '@/modules/auth/components/role-form';
import { edit, index, update } from '@/routes/roles';

type Props = {
    permissions: SelectedPermission[];
    model: {
        id: number;
        name: string;
        permissions: SelectedPermission[];
    };
};

export default function Edit({ model, permissions }: Props) {
    const t = useTranslations();
    const form = useForm<RoleFormData>({
        name: model.name,
        permissions: model.permissions.map((permission) => permission.id),
    });

    return (
        <ResourceEditContent
            pageTitle={t('roles.edit_named', { name: model.name })}
            model={model}
            form={form}
            storeUrl={null}
            updateUrl={update.url(model.id)}
            titles={{ create: t('roles.new'), edit: t('roles.edit') }}
            backHref={index.url()}
        >
            <RoleFields form={form} permissions={permissions} />
        </ResourceEditContent>
    );
}

Edit.layout = (page: Props & { translations: Translations }) => ({
    breadcrumbs: [
        {
            title: translate(page.translations, 'roles.title'),
            href: index.url(),
            icon: <ShieldCheck />,
        },
        {
            title: translate(page.translations, 'roles.edit_named', {
                name: page.model.name,
            }),
            href: edit.url(page.model.id),
        },
    ],
});
