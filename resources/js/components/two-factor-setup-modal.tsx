import { Form } from '@inertiajs/react';
import { Check, Copy } from 'lucide-react';
import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import {
    Alert,
    AlertContent,
    AlertIndicator,
    AlertTitle,
} from '@/components/tailgrids/core/alert';
import { Button } from '@/components/tailgrids/core/button';
import {
    Dialog,
    DialogBody,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/tailgrids/core/dialog';
import { FieldError, FieldLabel } from '@/components/tailgrids/core/field';
import { Input } from '@/components/tailgrids/core/input';
import { TextField } from '@/components/tailgrids/core/text-field';
import { useAppearance } from '@/hooks/use-appearance';
import { useClipboard } from '@/hooks/use-clipboard';
import { useTranslations } from '@/hooks/use-translations';
import { OTP_MAX_LENGTH } from '@/hooks/use-two-factor-auth';
import { confirm } from '@/routes/two-factor';

function QrCodeFrame({ qrCodeSvg }: { qrCodeSvg: string | null }) {
    const { resolvedAppearance } = useAppearance();
    const t = useTranslations();

    return (
        <div className="mx-auto aspect-square w-64 rounded-lg border border-gray-200 p-5 dark:border-gray-800">
            {qrCodeSvg ? (
                <div
                    className="aspect-square w-full rounded-lg bg-white p-2 [&_svg]:size-full"
                    dangerouslySetInnerHTML={{ __html: qrCodeSvg }}
                    style={{
                        filter:
                            resolvedAppearance === 'dark'
                                ? 'invert(1) brightness(1.5)'
                                : undefined,
                    }}
                />
            ) : (
                <div className="flex h-full items-center justify-center text-sm text-gray-500 dark:text-gray-400">
                    {t('common.loading')}
                </div>
            )}
        </div>
    );
}

function SetupKeyField({ manualSetupKey }: { manualSetupKey: string | null }) {
    const t = useTranslations();
    const [copiedText, copy] = useClipboard();
    const CopyIcon = copiedText === manualSetupKey ? Check : Copy;

    return (
        <div className="flex w-full items-center gap-2 rounded-lg border border-gray-200 pr-2 dark:border-gray-800">
            <input
                type="text"
                readOnly
                value={manualSetupKey ?? t('common.loading')}
                className="w-full bg-transparent p-3 text-sm text-gray-800 outline-none dark:text-white/90"
            />
            {manualSetupKey && (
                <Button
                    variant="ghost"
                    size="sm"
                    aria-label={t('auth.two_factor_copy_setup_key')}
                    onPress={() => copy(manualSetupKey)}
                >
                    <CopyIcon size={18} />
                </Button>
            )}
        </div>
    );
}

function TwoFactorSetupStep({
    qrCodeSvg,
    manualSetupKey,
    buttonText,
    onNextStep,
    errors,
}: {
    qrCodeSvg: string | null;
    manualSetupKey: string | null;
    buttonText: string;
    onNextStep: () => void;
    errors: string[];
}) {
    const t = useTranslations();

    if (errors.length) {
        return (
            <>
                {errors.map((error) => (
                    <Alert key={error} status="error">
                        <AlertIndicator />
                        <AlertContent>
                            <AlertTitle>{t(error)}</AlertTitle>
                        </AlertContent>
                    </Alert>
                ))}
            </>
        );
    }

    return (
        <>
            <QrCodeFrame qrCodeSvg={qrCodeSvg} />

            <Button className="w-full" onPress={onNextStep}>
                {buttonText}
            </Button>

            <p className="text-center text-sm text-gray-500 dark:text-gray-400">
                {t('auth.two_factor_enter_code_manually')}
            </p>

            <SetupKeyField manualSetupKey={manualSetupKey} />
        </>
    );
}

function TwoFactorVerificationStep({
    onClose,
    onBack,
}: {
    onClose: () => void;
    onBack: () => void;
}) {
    const t = useTranslations();
    const [code, setCode] = useState<string>('');

    return (
        <Form
            noValidate
            {...confirm.form()}
            onSuccess={() => onClose()}
            resetOnError
            resetOnSuccess
        >
            {({
                processing,
                errors,
            }: {
                processing: boolean;
                errors?: { confirmTwoFactorAuthentication?: { code?: string } };
            }) => (
                <>
                    <TextField
                        name="code"
                        value={code}
                        onChange={setCode}
                        disabled={processing}
                        invalid={Boolean(
                            errors?.confirmTwoFactorAuthentication?.code,
                        )}
                        className="flex w-full flex-col gap-1.5"
                    >
                        <FieldLabel>{t('auth.auth_code_title')}</FieldLabel>
                        <Input
                            inputMode="numeric"
                            autoComplete="one-time-code"
                            maxLength={OTP_MAX_LENGTH}
                            placeholder="000000"
                            className="w-full text-center text-lg tracking-[0.5em]"
                            autoFocus
                        />
                        <FieldError>
                            {errors?.confirmTwoFactorAuthentication?.code}
                        </FieldError>
                    </TextField>

                    <DialogFooter className="sm:justify-between">
                        <Button
                            type="button"
                            appearance="outline"
                            onPress={onBack}
                            disabled={processing}
                        >
                            {t('common.back')}
                        </Button>
                        <Button
                            type="submit"
                            disabled={
                                processing || code.length < OTP_MAX_LENGTH
                            }
                            pending={processing}
                        >
                            {t('common.confirm')}
                        </Button>
                    </DialogFooter>
                </>
            )}
        </Form>
    );
}

type Props = {
    isOpen: boolean;
    onClose: () => void;
    requiresConfirmation: boolean;
    twoFactorEnabled: boolean;
    qrCodeSvg: string | null;
    manualSetupKey: string | null;
    clearSetupData: () => void;
    fetchSetupData: () => Promise<void>;
    errors: string[];
};

export default function TwoFactorSetupModal({
    isOpen,
    onClose,
    requiresConfirmation,
    twoFactorEnabled,
    qrCodeSvg,
    manualSetupKey,
    clearSetupData,
    fetchSetupData,
    errors,
}: Props) {
    const t = useTranslations();
    const [showVerificationStep, setShowVerificationStep] =
        useState<boolean>(false);

    const modalConfig = useMemo<{
        title: string;
        description: string;
        buttonText: string;
    }>(() => {
        if (twoFactorEnabled) {
            return {
                title: t('auth.two_factor_enabled_title'),
                description: t('auth.two_factor_enabled_description'),
                buttonText: t('common.close'),
            };
        }

        if (showVerificationStep) {
            return {
                title: t('auth.two_factor_verify_title'),
                description: t('auth.two_factor_verify_description'),
                buttonText: t('auth.continue_button'),
            };
        }

        return {
            title: t('auth.two_factor_setup_title'),
            description: t('auth.two_factor_setup_description'),
            buttonText: t('auth.continue_button'),
        };
    }, [twoFactorEnabled, showVerificationStep, t]);

    const handleClose = useCallback(() => {
        setShowVerificationStep(false);
        clearSetupData();
        onClose();
    }, [onClose, clearSetupData]);

    const handleModalNextStep = useCallback(() => {
        if (requiresConfirmation) {
            setShowVerificationStep(true);

            return;
        }

        handleClose();
    }, [requiresConfirmation, handleClose]);

    const fetchSetupDataRef = useRef(fetchSetupData);

    useEffect(() => {
        fetchSetupDataRef.current = fetchSetupData;
    }, [fetchSetupData]);

    useEffect(() => {
        if (isOpen && !qrCodeSvg) {
            fetchSetupDataRef.current();
        }
    }, [isOpen, qrCodeSvg]);

    return (
        <Dialog
            isOpen={isOpen}
            onOpenChange={(open) => {
                if (!open) {
                    handleClose();
                }
            }}
        >
            <DialogHeader>
                <DialogTitle>{modalConfig.title}</DialogTitle>
                <DialogDescription>{modalConfig.description}</DialogDescription>
            </DialogHeader>

            <DialogBody className="flex flex-col items-center space-y-5">
                {showVerificationStep ? (
                    <TwoFactorVerificationStep
                        onClose={handleClose}
                        onBack={() => setShowVerificationStep(false)}
                    />
                ) : (
                    <TwoFactorSetupStep
                        qrCodeSvg={qrCodeSvg}
                        manualSetupKey={manualSetupKey}
                        buttonText={modalConfig.buttonText}
                        onNextStep={handleModalNextStep}
                        errors={errors}
                    />
                )}
            </DialogBody>
        </Dialog>
    );
}
