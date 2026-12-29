import type { InertiaFormProps } from '@inertiajs/react';
import { SelectField } from '@/components/select-field';
import {
    FieldDescription,
    FieldError,
    FieldLabel,
} from '@/components/tailgrids/core/field';
import { Input } from '@/components/tailgrids/core/input';
import { TextField } from '@/components/tailgrids/core/text-field';
import { useTranslations } from '@/hooks/use-translations';
import type { ContentLocaleOption } from '@/modules/pages/components/content-form-fields';

export type SubscriberFormData = {
    email: string;
    name: string;
    locale: string;
};

export type SubscriberModel = {
    id: number | null;
    email: string | null;
    name: string | null;
    locale: string;
};

/** The initial `useForm` data of a subscriber. */
export function subscriberFormData(model: SubscriberModel): SubscriberFormData {
    return {
        email: model.email ?? '',
        name: model.name ?? '',
        locale: model.locale,
    };
}

export function SubscriberFields({
    form,
    locales,
}: {
    form: InertiaFormProps<SubscriberFormData>;
    locales: ContentLocaleOption[];
}) {
    const t = useTranslations();

    return (
        <>
            <TextField
                type="email"
                value={form.data.email}
                onChange={(value) => form.setData('email', value)}
                invalid={Boolean(form.errors.email)}
                className="flex w-full flex-col gap-1.5"
            >
                <FieldLabel>{t('subscribers.email')}</FieldLabel>
                <Input className="w-full" />
                <FieldDescription>
                    {t('subscribers.email_help')}
                </FieldDescription>
                <FieldError>{form.errors.email}</FieldError>
            </TextField>

            <TextField
                value={form.data.name}
                onChange={(value) => form.setData('name', value)}
                invalid={Boolean(form.errors.name)}
                className="flex w-full flex-col gap-1.5"
            >
                <FieldLabel>{t('subscribers.name')}</FieldLabel>
                <Input className="w-full" />
                <FieldError>{form.errors.name}</FieldError>
            </TextField>

            <div className="flex flex-col gap-1.5">
                <SelectField
                    label={t('subscribers.language')}
                    value={form.data.locale}
                    onChange={(value) => form.setData('locale', value)}
                    options={locales.map((locale) => ({
                        value: locale.code,
                        label: locale.name,
                    }))}
                />
                <FieldDescription>
                    {t('subscribers.language_help')}
                </FieldDescription>
            </div>
        </>
    );
}
