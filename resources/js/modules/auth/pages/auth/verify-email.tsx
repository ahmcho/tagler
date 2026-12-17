import { Form, Head, Link } from '@inertiajs/react';
import { Button } from '@/components/tailgrids/core/button';
import { translate, useTranslations } from '@/hooks/use-translations';
import type { Translations } from '@/hooks/use-translations';
import { logout } from '@/routes';
import { send } from '@/routes/verification';

export default function VerifyEmail() {
    const t = useTranslations();

    return (
        <>
            <Head title={t('auth.verify_email_title')} />

            <Form noValidate {...send.form()} className="space-y-6 text-center">
                {({ processing }) => (
                    <>
                        <Button
                            type="submit"
                            className="w-full"
                            appearance="outline"
                            pending={processing}
                            disabled={processing}
                        >
                            {t('auth.resend_verification')}
                        </Button>

                        <Link
                            href={logout()}
                            className="mx-auto block text-sm font-medium text-primary-500 hover:text-primary-600"
                        >
                            {t('common.nav.logout')}
                        </Link>
                    </>
                )}
            </Form>
        </>
    );
}

VerifyEmail.layout = (page: { translations: Translations }) => ({
    title: translate(page.translations, 'auth.verify_email_title'),
    description: translate(page.translations, 'auth.verify_email_description'),
});
