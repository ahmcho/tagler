import { Form } from '@inertiajs/react';
import { Eye, EyeOff, LockKeyhole, RefreshCw } from 'lucide-react';
import { useCallback, useEffect, useState } from 'react';
import {
    Alert,
    AlertContent,
    AlertIndicator,
    AlertTitle,
} from '@/components/tailgrids/core/alert';
import { Button } from '@/components/tailgrids/core/button';
import {
    Card,
    CardContent,
    CardHeader,
} from '@/components/tailgrids/core/card';
import { useTranslations } from '@/hooks/use-translations';
import { regenerateRecoveryCodes } from '@/routes/two-factor';

type Props = {
    recoveryCodesList: string[];
    fetchRecoveryCodes: () => Promise<void>;
    errors: string[];
};

type RecoveryCodesToolbarProps = {
    codesAreVisible: boolean;
    canRegenerateCodes: boolean;
    onToggleVisibility: () => void;
    fetchRecoveryCodes: () => Promise<void>;
};

function RecoveryCodesToolbar({
    codesAreVisible,
    canRegenerateCodes,
    onToggleVisibility,
    fetchRecoveryCodes,
}: RecoveryCodesToolbarProps) {
    const t = useTranslations();
    const RecoveryCodeIcon = codesAreVisible ? EyeOff : Eye;

    return (
        <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <Button
                onPress={onToggleVisibility}
                aria-expanded={codesAreVisible}
                aria-controls="recovery-codes-section"
            >
                <RecoveryCodeIcon size={16} aria-hidden="true" />
                {codesAreVisible
                    ? t('auth.recovery_codes_hide')
                    : t('auth.recovery_codes_view')}
            </Button>

            {canRegenerateCodes && (
                <Form
                    noValidate
                    {...regenerateRecoveryCodes.form()}
                    options={{ preserveScroll: true }}
                    onSuccess={fetchRecoveryCodes}
                >
                    {({ processing }) => (
                        <Button
                            type="submit"
                            appearance="outline"
                            disabled={processing}
                            pending={processing}
                        >
                            <RefreshCw size={16} />
                            {t('auth.recovery_codes_regenerate')}
                        </Button>
                    )}
                </Form>
            )}
        </div>
    );
}

function RecoveryCodeList({ codes }: { codes: string[] }) {
    const t = useTranslations();

    return (
        <div
            className="grid gap-1 rounded-lg bg-gray-50 p-4 font-mono text-sm text-gray-800 dark:bg-white/[0.03] dark:text-white/90"
            role="list"
            aria-label={t('auth.recovery_codes')}
        >
            {codes.length ? (
                codes.map((code) => (
                    <div key={code} role="listitem" className="select-text">
                        {code}
                    </div>
                ))
            ) : (
                <div className="text-gray-500 dark:text-gray-400">
                    {t('common.loading')}
                </div>
            )}
        </div>
    );
}

type RecoveryCodesSectionProps = {
    codes: string[];
    errors: string[];
};

function RecoveryCodesSection({ codes, errors }: RecoveryCodesSectionProps) {
    const t = useTranslations();
    const [hintStart, hintEnd] = t('auth.recovery_codes_hint').split(':action');

    return (
        <div id="recovery-codes-section" className="space-y-3">
            {errors.map((error) => (
                <Alert key={error} status="error">
                    <AlertIndicator />
                    <AlertContent>
                        <AlertTitle>{t(error)}</AlertTitle>
                    </AlertContent>
                </Alert>
            ))}

            {!errors.length && (
                <>
                    <RecoveryCodeList codes={codes} />

                    <p className="text-xs text-gray-500 dark:text-gray-400">
                        {hintStart}
                        <span className="font-bold">
                            {t('auth.recovery_codes_regenerate')}
                        </span>
                        {hintEnd}
                    </p>
                </>
            )}
        </div>
    );
}

export default function TwoFactorRecoveryCodes({
    recoveryCodesList,
    fetchRecoveryCodes,
    errors,
}: Props) {
    const t = useTranslations();
    const [codesAreVisible, setCodesAreVisible] = useState<boolean>(false);
    const canRegenerateCodes = recoveryCodesList.length > 0 && codesAreVisible;

    const toggleCodesVisibility = useCallback(async () => {
        if (!codesAreVisible && !recoveryCodesList.length) {
            await fetchRecoveryCodes();
        }

        setCodesAreVisible(!codesAreVisible);
    }, [codesAreVisible, recoveryCodesList.length, fetchRecoveryCodes]);

    useEffect(() => {
        if (!recoveryCodesList.length) {
            fetchRecoveryCodes();
        }
    }, [recoveryCodesList.length, fetchRecoveryCodes]);

    return (
        <Card className="border border-gray-200 shadow-none dark:border-gray-800">
            <CardHeader>
                <div>
                    <h3 className="flex items-center gap-2 text-base font-semibold text-gray-800 dark:text-white/90">
                        <LockKeyhole size={16} aria-hidden="true" />
                        {t('auth.recovery_codes_title')}
                    </h3>
                    <p className="text-sm text-gray-500 dark:text-gray-400">
                        {t('auth.recovery_codes_description')}
                    </p>
                </div>
            </CardHeader>
            <CardContent className="space-y-4">
                <RecoveryCodesToolbar
                    codesAreVisible={codesAreVisible}
                    canRegenerateCodes={canRegenerateCodes}
                    onToggleVisibility={toggleCodesVisibility}
                    fetchRecoveryCodes={fetchRecoveryCodes}
                />

                {codesAreVisible && (
                    <RecoveryCodesSection
                        codes={recoveryCodesList}
                        errors={errors}
                    />
                )}
            </CardContent>
        </Card>
    );
}
