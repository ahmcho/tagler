import { Form, Head } from '@inertiajs/react';
import { Save, Settings, ShieldCheck } from 'lucide-react';
import type { ReactNode } from 'react';
import { useEffect, useRef, useState } from 'react';
import SecurityController from '@/actions/Tagler/Modules/Auth/Controllers/Admin/SecurityController';
import { PasswordField } from '@/components/password-field';
import { Button } from '@/components/tailgrids/core/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/tailgrids/core/card';
import { FieldGroup } from '@/components/tailgrids/core/field';
import TwoFactorRecoveryCodes from '@/components/two-factor-recovery-codes';
import TwoFactorSetupModal from '@/components/two-factor-setup-modal';
import { translate, useTranslations } from '@/hooks/use-translations';
import type { Translations } from '@/hooks/use-translations';
import { useTwoFactorAuth } from '@/hooks/use-two-factor-auth';
import { edit } from '@/routes/security';
import { disable, enable } from '@/routes/two-factor';

type Props = {
    canManageTwoFactor?: boolean;
    requiresConfirmation?: boolean;
    twoFactorEnabled?: boolean;
};

function SectionHeader({
    title,
    description,
    action,
}: {
    title: string;
    description: string;
    action?: ReactNode;
}) {
    return (
        <CardHeader>
            <div className="flex items-start justify-between gap-4">
                <div>
                    <CardTitle>{title}</CardTitle>
                    <CardDescription>{description}</CardDescription>
                </div>
                {action}
            </div>
        </CardHeader>
    );
}

export default function Security({
    canManageTwoFactor = false,
    requiresConfirmation = false,
    twoFactorEnabled = false,
}: Props) {
    const t = useTranslations();
    const passwordInput = useRef<HTMLInputElement>(null);
    const currentPasswordInput = useRef<HTMLInputElement>(null);

    const {
        qrCodeSvg,
        hasSetupData,
        manualSetupKey,
        clearSetupData,
        clearTwoFactorAuthData,
        fetchSetupData,
        recoveryCodesList,
        fetchRecoveryCodes,
        errors,
    } = useTwoFactorAuth();
    const [showSetupModal, setShowSetupModal] = useState<boolean>(false);
    const prevTwoFactorEnabled = useRef(twoFactorEnabled);

    useEffect(() => {
        if (prevTwoFactorEnabled.current && !twoFactorEnabled) {
            clearTwoFactorAuthData();
        }

        prevTwoFactorEnabled.current = twoFactorEnabled;
    }, [twoFactorEnabled, clearTwoFactorAuthData]);

    const twoFactorAction = hasSetupData ? (
        <Button onPress={() => setShowSetupModal(true)}>
            <ShieldCheck className="size-4" />
            {t('auth.two_factor_continue_setup')}
        </Button>
    ) : (
        <Form
            noValidate
            {...enable.form()}
            onSuccess={() => setShowSetupModal(true)}
        >
            {({ processing }) => (
                <Button
                    type="submit"
                    disabled={processing}
                    pending={processing}
                >
                    <ShieldCheck className="size-4" />
                    {t('auth.two_factor_enable')}
                </Button>
            )}
        </Form>
    );

    return (
        <>
            <Head title={t('settings.security_settings')} />

            <div className="space-y-6">
                <Card>
                    <SectionHeader
                        title={t('settings.password_update_heading')}
                        description={t('settings.password_update_description')}
                    />
                    <Form
                        noValidate
                        {...SecurityController.update.form()}
                        options={{
                            preserveScroll: true,
                        }}
                        resetOnError={[
                            'password',
                            'password_confirmation',
                            'current_password',
                        ]}
                        resetOnSuccess
                        onError={(errors) => {
                            if (errors.password) {
                                passwordInput.current?.focus();
                            }

                            if (errors.current_password) {
                                currentPasswordInput.current?.focus();
                            }
                        }}
                    >
                        {({ errors, processing }) => (
                            <>
                                <CardContent>
                                    <FieldGroup>
                                        <PasswordField
                                            name="current_password"
                                            inputRef={currentPasswordInput}
                                            label={t(
                                                'settings.current_password',
                                            )}
                                            autoComplete="current-password"
                                            placeholder={t(
                                                'settings.current_password',
                                            )}
                                            error={errors.current_password}
                                        />

                                        <PasswordField
                                            name="password"
                                            inputRef={passwordInput}
                                            label={t('settings.new_password')}
                                            autoComplete="new-password"
                                            placeholder={t(
                                                'settings.new_password',
                                            )}
                                            error={errors.password}
                                        />

                                        <PasswordField
                                            name="password_confirmation"
                                            label={t(
                                                'settings.password_confirmation',
                                            )}
                                            autoComplete="new-password"
                                            placeholder={t(
                                                'settings.password_confirmation',
                                            )}
                                            error={errors.password_confirmation}
                                        />
                                    </FieldGroup>
                                </CardContent>

                                <CardFooter className="flex justify-end pt-6">
                                    <Button
                                        type="submit"
                                        disabled={processing}
                                        pending={processing}
                                        data-test="update-password-button"
                                    >
                                        <Save className="size-4" />
                                        {t('common.save')}
                                    </Button>
                                </CardFooter>
                            </>
                        )}
                    </Form>
                </Card>

                {canManageTwoFactor && (
                    <Card>
                        <SectionHeader
                            title={t('auth.two_factor_manage_title')}
                            description={t(
                                'auth.two_factor_manage_description',
                            )}
                            action={
                                twoFactorEnabled ? undefined : twoFactorAction
                            }
                        />
                        <CardContent className="space-y-6 pb-5">
                            {twoFactorEnabled ? (
                                <>
                                    <p className="text-sm text-text-100">
                                        {t('auth.two_factor_enabled_hint')}
                                    </p>

                                    <Form noValidate {...disable.form()}>
                                        {({ processing }) => (
                                            <Button
                                                variant="danger"
                                                type="submit"
                                                disabled={processing}
                                            >
                                                {t('auth.two_factor_disable')}
                                            </Button>
                                        )}
                                    </Form>

                                    <TwoFactorRecoveryCodes
                                        recoveryCodesList={recoveryCodesList}
                                        fetchRecoveryCodes={fetchRecoveryCodes}
                                        errors={errors}
                                    />
                                </>
                            ) : (
                                <>
                                    <p className="text-sm text-text-100">
                                        {t('auth.two_factor_disabled_hint')}
                                    </p>
                                </>
                            )}

                            <TwoFactorSetupModal
                                isOpen={showSetupModal}
                                onClose={() => setShowSetupModal(false)}
                                requiresConfirmation={requiresConfirmation}
                                twoFactorEnabled={twoFactorEnabled}
                                qrCodeSvg={qrCodeSvg}
                                manualSetupKey={manualSetupKey}
                                clearSetupData={clearSetupData}
                                fetchSetupData={fetchSetupData}
                                errors={errors}
                            />
                        </CardContent>
                    </Card>
                )}
            </div>
        </>
    );
}

Security.layout = (page: { translations: Translations }) => ({
    breadcrumbs: [
        {
            title: translate(page.translations, 'settings.security_settings'),
            href: edit().url,
            icon: <Settings />,
        },
    ],
});
