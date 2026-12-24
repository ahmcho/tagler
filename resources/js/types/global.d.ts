import type { Translations } from '@/hooks/use-translations';
import type { Auth } from '@/types/auth';
import type { SupportedLocale } from '@/types/locale';

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            logo: string;
            favicon: string;
            /** Only on admin pages. */
            backendPath?: string;
            timeHourCycle: 12 | 24;
            dateFormat: string;
            dateTimeFormat: string;
            timezone: string;
            auth: Auth;
            can: Record<string, boolean>;
            translations: Translations;
            locale: string;
            supportedLocales: SupportedLocale[];
            [key: string]: unknown;
        };
    }
}
