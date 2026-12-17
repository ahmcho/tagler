import { Form, Head, Link } from '@inertiajs/react';
import { Button } from '@/components/tailgrids/core/button';
import { FieldError, FieldLabel } from '@/components/tailgrids/core/field';
import { Input } from '@/components/tailgrids/core/input';
import { TextField } from '@/components/tailgrids/core/text-field';
import { translate, useTranslations } from '@/hooks/use-translations';
import type { Translations } from '@/hooks/use-translations';
import { login } from '@/routes';
import { email } from '@/routes/password';

export default function ForgotPassword() {
    const t = useTranslations();

    return (
        <>
            <Head title={t('auth.forgot_password_title')} />

            <Form noValidate {...email.form()} className="space-y-5">
                {({ processing, errors }) => (
                    <>
                        <TextField
                            name="email"
                            type="email"
                            autoComplete="off"
                            autoFocus
                            invalid={Boolean(errors.email)}
                            className="flex w-full flex-col gap-1.5"
                        >
                            <FieldLabel>{t('auth.email_address')}</FieldLabel>
                            <Input
                                placeholder="email@example.com"
                                className="w-full"
                            />
                            <FieldError>{errors.email}</FieldError>
                        </TextField>

                        <Button
                            type="submit"
                            className="w-full"
                            pending={processing}
                            disabled={processing}
                            data-test="email-password-reset-link-button"
                        >
                            {t('auth.send_reset_link')}
                        </Button>
                    </>
                )}
            </Form>

            <p className="mt-5 text-center text-sm text-gray-500 dark:text-gray-400">
                {t('auth.back_to_label')}{' '}
                <Link
                    href={login()}
                    className="font-medium text-primary-500 hover:text-primary-600"
                >
                    {t('auth.login')}
                </Link>
            </p>
        </>
    );
}

ForgotPassword.layout = (page: { translations: Translations }) => ({
    title: translate(page.translations, 'auth.forgot_password_title'),
    description: translate(
        page.translations,
        'auth.forgot_password_description',
    ),
});
