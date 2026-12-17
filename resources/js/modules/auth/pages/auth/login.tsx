import { Form, Head, Link } from '@inertiajs/react';
import { PasswordField } from '@/components/password-field';
import { Button } from '@/components/tailgrids/core/button';
import { Checkbox } from '@/components/tailgrids/core/checkbox';
import { FieldError, FieldLabel } from '@/components/tailgrids/core/field';
import { Input } from '@/components/tailgrids/core/input';
import { TextField } from '@/components/tailgrids/core/text-field';
import { translate, useTranslations } from '@/hooks/use-translations';
import type { Translations } from '@/hooks/use-translations';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

type Props = {
    canResetPassword: boolean;
};

export default function Login({ canResetPassword }: Props) {
    const t = useTranslations();

    return (
        <>
            <Head title={t('auth.login')} />

            <Form
                noValidate
                {...store.form()}
                resetOnSuccess={['password']}
                className="space-y-5"
            >
                {({ processing, errors }) => (
                    <>
                        <TextField
                            name="email"
                            type="email"
                            autoComplete="email"
                            autoFocus
                            required
                            invalid={Boolean(errors.email)}
                            className="flex w-full flex-col gap-1.5"
                        >
                            <FieldLabel>{t('auth.email_address')}</FieldLabel>
                            <Input
                                placeholder="email@example.com"
                                tabIndex={1}
                                className="w-full"
                            />
                            <FieldError>{errors.email}</FieldError>
                        </TextField>

                        <PasswordField
                            name="password"
                            label={t('auth.password')}
                            required
                            tabIndex={2}
                            autoComplete="current-password"
                            placeholder={t('auth.password')}
                            error={errors.password}
                        />

                        <div className="flex items-center justify-between">
                            <label className="flex items-center gap-3 text-sm text-gray-700 dark:text-gray-400">
                                <Checkbox name="remember" tabIndex={3} />
                                {t('auth.remember_me')}
                            </label>
                            {canResetPassword && (
                                <Link
                                    href={request()}
                                    tabIndex={4}
                                    className="text-sm font-medium text-primary-500 hover:text-primary-600"
                                >
                                    {t('auth.forgot_password_link')}
                                </Link>
                            )}
                        </div>

                        <Button
                            type="submit"
                            className="w-full"
                            disabled={processing}
                            pending={processing}
                            data-test="login-button"
                        >
                            {t('auth.login')}
                        </Button>
                    </>
                )}
            </Form>
        </>
    );
}

Login.layout = (page: { translations: Translations }) => ({
    title: translate(page.translations, 'auth.login_title'),
    description: translate(page.translations, 'auth.login_description'),
});
