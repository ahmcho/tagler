import type { InertiaFormProps } from '@inertiajs/react';
import { DualListBox } from '@/components/dual-list-box';
import { PasswordField } from '@/components/password-field';
import {
    FieldError,
    FieldLabel,
    FieldLegend,
} from '@/components/tailgrids/core/field';
import { Input } from '@/components/tailgrids/core/input';
import { TextField } from '@/components/tailgrids/core/text-field';
import { Toggle } from '@/components/tailgrids/core/toggle';
import { useTranslations } from '@/hooks/use-translations';
import { ModelStatusEnum } from '@/types/generated';

export type RoleOption = {
    id: number;
    name: string;
};

export type UserFormData = {
    name: string;
    email: string;
    status: ModelStatusEnum;
    password: string;
    password_confirmation: string;
    roles: number[];
};

type Props = {
    form: InertiaFormProps<UserFormData>;
    roles: RoleOption[];
    /** Derived from the model id by `ResourceForm`, never passed by a page. */
    isCreating: boolean;
};

/** User fields only. The shared `ResourceForm` provides the form and buttons. */
export function UserFields({ form, roles, isCreating }: Props) {
    const t = useTranslations();
    const roleOptions = roles.map((role) => ({
        value: role.id,
        label: role.name,
    }));

    return (
        <>
            <TextField
                value={form.data.name}
                onChange={(value) => form.setData('name', value)}
                invalid={Boolean(form.errors.name)}
                className="flex w-full flex-col gap-1.5"
            >
                <FieldLabel>{t('users.name')}</FieldLabel>
                <Input className="w-full" />
                <FieldError>{form.errors.name}</FieldError>
            </TextField>

            <TextField
                value={form.data.email}
                onChange={(value) => form.setData('email', value)}
                invalid={Boolean(form.errors.email)}
                className="flex w-full flex-col gap-1.5"
            >
                <FieldLabel>{t('users.email')}</FieldLabel>
                <Input type="email" className="w-full" />
                <FieldError>{form.errors.email}</FieldError>
            </TextField>

            <fieldset className="flex flex-col gap-3">
                <FieldLegend variant="label">{t('users.status')}</FieldLegend>

                <Toggle
                    label={t('common.status_active')}
                    checked={form.data.status === ModelStatusEnum.Active}
                    onChange={(event) =>
                        form.setData(
                            'status',
                            event.target.checked
                                ? ModelStatusEnum.Active
                                : ModelStatusEnum.Inactive,
                        )
                    }
                />

                <FieldError>{form.errors.status}</FieldError>
            </fieldset>

            <PasswordField
                label={
                    isCreating
                        ? t('users.password')
                        : t('users.new_password_hint')
                }
                value={form.data.password}
                onChange={(value) => form.setData('password', value)}
                error={form.errors.password}
                autoComplete="new-password"
            />

            <PasswordField
                label={t('users.password_confirmation')}
                value={form.data.password_confirmation}
                onChange={(value) =>
                    form.setData('password_confirmation', value)
                }
                error={form.errors.password_confirmation}
                autoComplete="new-password"
            />

            <fieldset className="flex flex-col gap-3">
                <FieldLegend variant="label">{t('roles.title')}</FieldLegend>

                <DualListBox
                    id="user-roles"
                    options={roleOptions}
                    value={form.data.roles}
                    onChange={(value) =>
                        form.setData(
                            'roles',
                            value.map((id) => Number(id)),
                        )
                    }
                    hasError={Boolean(form.errors.roles)}
                />

                {form.errors.roles && (
                    <p className="text-sm text-input-error">
                        {form.errors.roles}
                    </p>
                )}
            </fieldset>
        </>
    );
}
