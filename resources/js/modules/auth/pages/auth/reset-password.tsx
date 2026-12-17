import { Form, Head } from '@inertiajs/react';
import { PasswordField } from '@/components/password-field';
import { Button } from '@/components/tailgrids/core/button';
import { FieldError, FieldLabel } from '@/components/tailgrids/core/field';
import { Input } from '@/components/tailgrids/core/input';
import { TextField } from '@/components/tailgrids/core/text-field';
import { translate, useTranslations } from '@/hooks/use-translations';
import type { Translations } from '@/hooks/use-translations';
import { update } from '@/routes/password';

type Props = {
    token: string;
    email: string;
};

export default function ResetPassword({ token, email }: Props) {
    const t = useTranslations();

    return (
        <>
            <Head title={t('auth.reset_password_title')} />

            <Form
                noValidate
                {...update.form()}
                transform={(data) => ({ ...data, token, email })}
                resetOnSuccess={['password', 'password_confirmation']}
                className="space-y-5"
            >
                {({ processing, errors }) => (
                    <>
                        <TextField
                            name="email"
                            type="email"
                            autoComplete="email"
                            defaultValue={email}
                            readOnly
                            invalid={Boolean(errors.email)}
                            className="flex w-full flex-col gap-1.5"
                        >
                            <FieldLabel>{t('auth.email')}</FieldLabel>
                            <Input className="w-full" />
                            <FieldError>{errors.email}</FieldError>
                        </TextField>

                        <PasswordField
                            name="password"
                            label={t('auth.password')}
                            autoComplete="new-password"
                            autoFocus
                            placeholder={t('auth.password')}
                            error={errors.password}
                        />

                        <PasswordField
                            name="password_confirmation"
                            label={t('auth.password_confirmation')}
                            autoComplete="new-password"
                            placeholder={t('auth.password_confirmation')}
                            error={errors.password_confirmation}
                        />

                        <Button
                            type="submit"
                            className="w-full"
                            pending={processing}
                            disabled={processing}
                            data-test="reset-password-button"
                        >
                            {t('auth.reset_button')}
                        </Button>
                    </>
                )}
            </Form>
        </>
    );
}

ResetPassword.layout = (page: { translations: Translations }) => ({
    title: translate(page.translations, 'auth.reset_password_title'),
    description: translate(
        page.translations,
        'auth.reset_password_description',
    ),
});
