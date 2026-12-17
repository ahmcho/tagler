import { router, usePage } from '@inertiajs/react';
import { Check, ChevronDown } from 'lucide-react';
import { useEffect } from 'react';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/tailgrids/core/dropdown';
import { useTranslations } from '@/hooks/use-translations';
import { LocaleFlag } from '@/modules/pages/components/locale-flag';
import { update } from '@/routes/locale';

/** The header menu that switches the admin interface language. */
export function LocaleSwitcher() {
    const { locale, supportedLocales } = usePage().props;
    const t = useTranslations();
    const activeLocale = supportedLocales.find(
        (candidate) => candidate.code === locale,
    );

    // A switch is a client visit, so the server-rendered `lang` must follow it.
    useEffect(() => {
        document.documentElement.lang = locale;
    }, [locale]);

    const select = (code: string) => {
        if (code !== locale) {
            router.put(
                update.url(),
                { locale: code },
                { preserveScroll: true },
            );
        }
    };

    return (
        <DropdownMenu>
            <DropdownMenuTrigger
                aria-label={t('common.language')}
                className="group flex h-10 items-center gap-2 rounded-full border border-base-200 bg-background-50 px-3 text-sm font-medium text-title-50 shadow-sm transition-all hover:bg-background-soft-50 focus-visible:bg-background-soft-50"
            >
                {activeLocale && (
                    <LocaleFlag
                        country={activeLocale.country}
                        label={activeLocale.name}
                        className="h-3.5 w-5 rounded-xs"
                    />
                )}
                <span className="uppercase">{locale}</span>
                <ChevronDown className="size-4 text-text-200 transition-transform group-data-[state=open]:rotate-180" />
            </DropdownMenuTrigger>

            <DropdownMenuContent
                placement="bottom end"
                className="min-w-48 p-1.5"
            >
                {supportedLocales.map((candidate) => (
                    <DropdownMenuItem
                        key={candidate.code}
                        id={candidate.code}
                        textValue={candidate.name}
                        className="cursor-pointer gap-2.5 py-2"
                        onAction={() => select(candidate.code)}
                    >
                        <LocaleFlag
                            country={candidate.country}
                            label={candidate.name}
                        />
                        <span className="flex-1">{candidate.name}</span>
                        {candidate.code === locale && (
                            <Check className="size-4 text-primary-500" />
                        )}
                    </DropdownMenuItem>
                ))}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
