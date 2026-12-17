import type { AlertStatus } from '@/components/tailgrids/core/alert';
import { translate } from '@/hooks/use-translations';
import type { Translations } from '@/hooks/use-translations';

export type FlashMessage = {
    status: AlertStatus;
    message: string;
};

/**
 * Fortify flashes these keys as the session `status`. They are not text, so
 * the toast shows the translation key's sentence for each one.
 */
const FORTIFY_STATUS_MESSAGES: Record<string, string> = {
    'password-updated': 'settings.password_updated',
    'profile-information-updated': 'settings.profile_updated',
    'recovery-codes-generated': 'auth.status.recovery_codes_generated',
    'two-factor-authentication-confirmed': 'auth.status.two_factor_confirmed',
    'two-factor-authentication-disabled': 'auth.status.two_factor_disabled',
    'two-factor-authentication-enabled': 'auth.status.two_factor_enabled',
    'verification-link-sent': 'auth.status.verification_link_sent',
};

const ALERT_STATUSES: readonly AlertStatus[] = [
    'default',
    'success',
    'warning',
    'error',
    'info',
];

function isAlertStatus(value: unknown): value is AlertStatus {
    return ALERT_STATUSES.some((status) => status === value);
}

/**
 * Picks the one message to toast for a response. The `toast` flash wins over
 * the session `status`. Returns null when the response carries no message.
 */
export function getFlashMessage(
    flash: Record<string, unknown> | undefined,
    status: unknown,
    translations?: Translations,
): FlashMessage | null {
    const toast = flash?.toast as
        | { type?: unknown; message?: unknown }
        | undefined;

    if (toast && typeof toast.message === 'string' && toast.message !== '') {
        return {
            status: isAlertStatus(toast.type) ? toast.type : 'default',
            message: toast.message,
        };
    }

    if (typeof status !== 'string' || status === '') {
        return null;
    }

    return {
        status: 'success',
        message: Object.hasOwn(FORTIFY_STATUS_MESSAGES, status)
            ? translate(translations, FORTIFY_STATUS_MESSAGES[status])
            : status,
    };
}
