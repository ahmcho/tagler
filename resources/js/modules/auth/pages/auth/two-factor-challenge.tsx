import { Form, Head, setLayoutProps } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import { Button } from '@/components/tailgrids/core/button';
import { FieldError, FieldLabel } from '@/components/tailgrids/core/field';
import { Input } from '@/components/tailgrids/core/input';
import { TextField } from '@/components/tailgrids/core/text-field';
import { useTranslations } from '@/hooks/use-translations';
import { OTP_MAX_LENGTH } from '@/hooks/use-two-factor-auth';
import { store } from '@/routes/two-factor/login';

export default function TwoFactorChallenge() {
    const t = useTranslations();
    const [showRecoveryInput, setShowRecoveryInput] = useState<boolean>(false);

    const authConfigContent = useMemo<{
        title: string;
        description: string;
        toggleText: string;
    }>(() => {
        if (showRecoveryInput) {
            return {
                title: t('auth.recovery_title'),
                description: t('auth.recovery_description'),
                toggleText: t('auth.recovery_toggle_text'),
            };
        }

        return {
            title: t('auth.auth_code_title'),
            description: t('auth.auth_code_description'),
            toggleText: t('auth.auth_code_toggle_text'),
        };
    }, [showRecoveryInput, t]);

    setLayoutProps({
        title: authConfigContent.title,
        description: authConfigContent.description,
    });

    return (
        <>
            <Head title={t('auth.two_factor_title')} />

            <Form
                noValidate
                {...store.form()}
                className="space-y-5"
                resetOnError
                resetOnSuccess={!showRecoveryInput}
            >
                {({ errors, processing, clearErrors }) => (
                    <>
                        {showRecoveryInput ? (
                            <TextField
                                name="recovery_code"
                                autoFocus
                                required
                                invalid={Boolean(errors.recovery_code)}
                                className="flex w-full flex-col gap-1.5"
                            >
                                <FieldLabel>
                                    {t('auth.recovery_title')}
                                </FieldLabel>
                                <Input
                                    placeholder={t(
                                        'auth.recovery_code_placeholder',
                                    )}
                                    className="w-full"
                                />
                                <FieldError>{errors.recovery_code}</FieldError>
                            </TextField>
                        ) : (
                            <TextField
                                name="code"
                                autoComplete="one-time-code"
                                autoFocus
                                disabled={processing}
                                invalid={Boolean(errors.code)}
                                className="flex w-full flex-col gap-1.5"
                            >
                                <FieldLabel>
                                    {t('auth.auth_code_title')}
                                </FieldLabel>
                                <Input
                                    inputMode="numeric"
                                    maxLength={OTP_MAX_LENGTH}
                                    placeholder="000000"
                                    className="w-full text-center text-lg tracking-[0.5em]"
                                />
                                <FieldError>{errors.code}</FieldError>
                            </TextField>
                        )}

                        <Button
                            type="submit"
                            className="w-full"
                            pending={processing}
                            disabled={processing}
                        >
                            {t('auth.continue_button')}
                        </Button>

                        <p className="text-center text-sm text-gray-500 dark:text-gray-400">
                            {t('auth.or_you_can')}{' '}
                            <button
                                type="button"
                                className="font-medium text-primary-500 hover:text-primary-600"
                                onClick={() => {
                                    setShowRecoveryInput(!showRecoveryInput);
                                    clearErrors();
                                }}
                            >
                                {authConfigContent.toggleText}
                            </button>
                        </p>
                    </>
                )}
            </Form>
        </>
    );
}
