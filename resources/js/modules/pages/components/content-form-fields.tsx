import { Info } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import {
    ButtonContext,
    Dialog,
    DialogTrigger,
    Popover,
} from 'react-aria-components';
import { FieldLabel } from '@/components/tailgrids/core/field';
import {
    InputGroup,
    InputGroupAddon,
    InputGroupButton,
} from '@/components/tailgrids/core/input-group';
import {
    Select,
    SelectContent,
    SelectIndicator,
    SelectItem,
    SelectLabel,
    SelectTrigger,
    SelectValue,
} from '@/components/tailgrids/core/select';
import {
    formatTime,
    TimePicker,
    TimePickerTrigger,
} from '@/components/tailgrids/core/time-picker';
import { useTranslations } from '@/hooks/use-translations';
import { LocaleFlag } from '@/modules/pages/components/locale-flag';
import { cn } from '@/utils/cn';

/**
 * Form parts shared by the page and post forms: language tabs, the status select, the publish time and error text.
 * They take plain values and callbacks, so they work with any `useForm` data shape.
 */

export type ContentLocaleOption = {
    code: string;
    name: string;
    country: string | null;
};

export type ContentStatus = 'draft' | 'published' | 'scheduled';

type FormErrors = Record<string, string | undefined>;

/** Translation keys of the status labels. */
const STATUS_LABELS: Record<ContentStatus, string> = {
    draft: 'common.draft',
    published: 'common.published',
    scheduled: 'common.scheduled',
};

/** Reads a nested error key such as `translations.en.slug`, which typed form errors do not list. */
export function errorFor(errors: object, key: string): string | undefined {
    return (errors as FormErrors)[key];
}

function localeHasErrors(errors: object, localeCode: string): boolean {
    return Object.keys(errors).some((key) =>
        key.startsWith(`translations.${localeCode}.`),
    );
}

/** Error text for fields that are not inside a react-aria text field, where FieldError renders nothing. */
export function ErrorMessage({ message }: { message?: string }) {
    return message ? (
        <p className="text-sm text-input-error">{message}</p>
    ) : null;
}

/** The language tabs. A tab turns red when its locale has any error. */
export function LocaleTabs({
    locales,
    activeLocale,
    errors,
    onSelect,
    className,
}: {
    locales: ContentLocaleOption[];
    activeLocale: string;
    errors: object;
    onSelect: (code: string) => void;
    className?: string;
}) {
    const t = useTranslations();

    return (
        <div
            role="tablist"
            aria-label={t('common.languages')}
            className={cn('flex flex-wrap gap-2', className)}
        >
            {locales.map((locale) => {
                const isActive = activeLocale === locale.code;

                return (
                    <button
                        key={locale.code}
                        type="button"
                        role="tab"
                        aria-selected={isActive}
                        aria-label={locale.name}
                        title={locale.name}
                        onClick={() => onSelect(locale.code)}
                        className={cn(
                            'inline-flex h-10 items-center gap-2 rounded-lg border px-3',
                            isActive
                                ? 'border-primary-500 bg-primary-500 text-white'
                                : 'border-base-200 text-title-50',
                            localeHasErrors(errors, locale.code) &&
                                'border-input-error-focus-border',
                        )}
                    >
                        <LocaleFlag
                            country={locale.country}
                            label={locale.name}
                        />
                        <span className="text-sm font-medium">
                            {locale.name}
                        </span>
                    </button>
                );
            })}
        </div>
    );
}

/** Language tabs with one panel: the active locale's fields, from `children`. Starts on the default locale. */
export function LocaleTabPanels({
    locales,
    defaultLocale,
    errors,
    children,
}: {
    locales: ContentLocaleOption[];
    defaultLocale: string;
    errors: object;
    children: (locale: ContentLocaleOption, isDefault: boolean) => ReactNode;
}) {
    const [activeLocale, setActiveLocale] = useState(defaultLocale);
    const locale = locales.find((option) => option.code === activeLocale);

    return (
        <div className="flex flex-col gap-4">
            <LocaleTabs
                locales={locales}
                activeLocale={activeLocale}
                errors={errors}
                onSelect={setActiveLocale}
            />
            {locale && (
                <div
                    key={locale.code}
                    role="tabpanel"
                    className="flex flex-col gap-6"
                >
                    {children(locale, locale.code === defaultLocale)}
                </div>
            )}
        </div>
    );
}

/** The status select with a help button that explains scheduling. */
export function StatusSelect({
    value,
    onChange,
    error,
    helpText,
}: {
    value: ContentStatus;
    onChange: (status: ContentStatus) => void;
    error?: string;
    helpText: string;
}) {
    const t = useTranslations();

    return (
        <div className="flex flex-col gap-1.5">
            <Select
                value={value}
                onChange={(key) => onChange(String(key) as ContentStatus)}
                isInvalid={Boolean(error)}
            >
                <SelectLabel>{t('common.status')}</SelectLabel>
                <InputGroup
                    className={cn(error && 'border-input-error-focus-border')}
                >
                    <SelectTrigger className="h-full flex-1 rounded-none border-none bg-transparent shadow-none focus:border-none focus:ring-0">
                        <SelectValue />
                        <SelectIndicator />
                    </SelectTrigger>
                    <InputGroupAddon align="inline-end">
                        <StatusHelp text={helpText} />
                    </InputGroupAddon>
                </InputGroup>
                <SelectContent>
                    {(Object.keys(STATUS_LABELS) as ContentStatus[]).map(
                        (status) => (
                            <SelectItem key={status} id={status}>
                                {t(STATUS_LABELS[status])}
                            </SelectItem>
                        ),
                    )}
                </SelectContent>
            </Select>
            <ErrorMessage message={error} />
        </div>
    );
}

export function PublishTimeField({
    value,
    onChange,
    hourCycle,
    error,
    label,
}: {
    /** Defaults to "Publish time". */
    label?: string;
    value: string;
    onChange: (time: string) => void;
    hourCycle: 12 | 24;
    error: string | undefined;
}) {
    const t = useTranslations();

    return (
        <div className="flex w-full flex-col gap-1.5">
            <FieldLabel>{label ?? t('common.publish_time')}</FieldLabel>
            <TimePicker hourCycle={hourCycle} value={value} onChange={onChange}>
                <TimePickerTrigger
                    className={cn(
                        'min-w-37.5 justify-start',
                        error && 'border-input-error-focus-border',
                    )}
                >
                    {formatTime(value, hourCycle) || t('common.select_time')}
                </TimePickerTrigger>
            </TimePicker>
            <ErrorMessage message={error} />
        </div>
    );
}

/** Small info button by the status field. Its popover explains scheduling. */
function StatusHelp({ text }: { text: string }) {
    const t = useTranslations();

    return (
        <ButtonContext.Provider value={null}>
            <DialogTrigger>
                <InputGroupButton aria-label={t('pages.about_scheduling')}>
                    <Info aria-hidden="true" />
                </InputGroupButton>
                <Popover
                    placement="bottom end"
                    className="max-w-72 rounded-lg border border-base-200 bg-dropdown-background p-3 text-sm text-title-50 shadow-md outline-hidden"
                >
                    <Dialog
                        aria-label={t('pages.about_scheduling')}
                        className="outline-none"
                    >
                        <p>{text}</p>
                    </Dialog>
                </Popover>
            </DialogTrigger>
        </ButtonContext.Provider>
    );
}

/**
 * One link per saved locale that opens a signed preview in a new tab. Previews show the saved version of each locale,
 * not the unsaved form, so pass the saved translations.
 */
export function PreviewLinks({
    locales,
    translations,
    previewUrl,
}: {
    locales: ContentLocaleOption[];
    translations: Record<string, { slug: string } | undefined>;
    previewUrl: (localeCode: string) => string;
}) {
    const t = useTranslations();
    const savable = locales.filter((locale) => translations[locale.code]?.slug);

    if (savable.length === 0) {
        return null;
    }

    return (
        <div className="flex flex-col gap-2">
            <FieldLabel>{t('pages.preview_saved')}</FieldLabel>
            <div className="flex flex-wrap gap-4 text-sm">
                {savable.map((locale) => (
                    <a
                        key={locale.code}
                        href={previewUrl(locale.code)}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="text-primary-500 hover:underline"
                    >
                        {locale.name}
                    </a>
                ))}
            </div>
        </div>
    );
}
