import { Form, Head } from '@inertiajs/react';
import { PasswordField } from '@/components/password-field';
import { Button } from '@/components/tailgrids/core/button';
import { translate, useTranslations } from '@/hooks/use-translations';
import type { Translations } from '@/hooks/use-translations';
import { store } from '@/routes/password/confirm';

export default function ConfirmPassword() {
    const t = useTranslations();

    return (
        <>
            <Head title={t('auth.confirm_password_title')} />

            <Form
                noValidate
                {...store.form()}
                resetOnSuccess={['password']}
                className="space-y-5"
            >
                {({ processing, errors }) => (
                    <>
                        <PasswordField
                            name="password"
                            label={t('auth.password')}
                            placeholder={t('auth.password')}
                            autoComplete="current-password"
                            autoFocus
                            error={errors.password}
                        />

                        <Button
                            type="submit"
                            className="w-full"
                            pending={processing}
                            disabled={processing}
                            data-test="confirm-password-button"
                        >
                            {t('auth.confirm_password_title')}
                        </Button>
                    </>
                )}
            </Form>
        </>
    );
}

ConfirmPassword.layout = (page: { translations: Translations }) => ({
    title: translate(page.translations, 'auth.confirm_password_heading'),
    description: translate(
        page.translations,
        'auth.confirm_password_description',
    ),
});
