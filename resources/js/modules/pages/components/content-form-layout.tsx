import { CircleAlert, Code, FileText, Search, Share2 } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import {
    TabContent,
    TabList,
    TabRoot,
    TabTrigger,
} from '@/components/tailgrids/core/tabs';
import { useTranslations } from '@/hooks/use-translations';
import { CodeSectionInput } from '@/modules/pages/components/code-section-field';
import type { CodeSectionField } from '@/modules/pages/components/code-section-field';
import {
    errorsOfTab,
    firstErrorLocation,
} from '@/modules/pages/components/content-form-errors';
import type { ContentFormTab } from '@/modules/pages/components/content-form-errors';
import { LocaleTabs } from '@/modules/pages/components/content-form-fields';
import type { ContentLocaleOption } from '@/modules/pages/components/content-form-fields';

const TAB_ICONS: Record<ContentFormTab, LucideIcon> = {
    content: FileText,
    search: Search,
    code: Code,
    social: Share2,
};

type Props = {
    locales: ContentLocaleOption[];
    defaultLocale: string;
    errors: object;
    /** Whether the form is being sent. When a send ends with errors, the first tab with an error opens. */
    processing: boolean;
    /** The text fields of one language. */
    renderContent: (localeCode: string) => ReactNode;
    /** The fields that are the same in every language. They sit in the side column. */
    side: ReactNode;
    searchLabel: string;
    /** The search and social fields of one language. */
    renderSearch: (localeCode: string) => ReactNode;
    /** Null when code sections are off or the user may not edit them. */
    codeField: CodeSectionField | null;
    code: string | null;
    onCodeChange: (code: string) => void;
    /** The linked social media post. Only the post form has it. */
    socialTab?: { label: string; content: ReactNode };
};

/**
 * The tabs of the page and post forms. The panels stay mounted, so the editors keep their undo history when the tab
 * changes. The language is shared by the content and search tabs.
 */
export function ContentFormLayout({
    locales,
    defaultLocale,
    errors,
    processing,
    renderContent,
    side,
    searchLabel,
    renderSearch,
    codeField,
    code,
    onCodeChange,
    socialTab,
}: Props) {
    const t = useTranslations();
    const [activeTab, setActiveTab] = useState<ContentFormTab>('content');
    const [activeLocale, setActiveLocale] = useState(defaultLocale);
    const [wasProcessing, setWasProcessing] = useState(processing);

    if (processing !== wasProcessing) {
        setWasProcessing(processing);

        const location = processing
            ? null
            : firstErrorLocation(errors, activeLocale);

        if (location) {
            setActiveTab(location.tab);
            setActiveLocale(location.locale);
        }
    }

    const tabs: { value: ContentFormTab; label: string }[] = [
        { value: 'content', label: t('common.content') },
        { value: 'search', label: searchLabel },
        ...(codeField
            ? [{ value: 'code' as const, label: codeField.label }]
            : []),
        ...(socialTab
            ? [{ value: 'social' as const, label: socialTab.label }]
            : []),
    ];

    const localePanel = (
        tab: ContentFormTab,
        render: (localeCode: string) => ReactNode,
    ) => (
        <div className="flex min-w-0 flex-col gap-6">
            <LocaleTabs
                locales={locales}
                activeLocale={activeLocale}
                errors={errorsOfTab(errors, tab)}
                onSelect={setActiveLocale}
                className="justify-start"
            />
            <div
                key={activeLocale}
                role="tabpanel"
                className="flex flex-col gap-6"
            >
                {render(activeLocale)}
            </div>
        </div>
    );

    return (
        <TabRoot
            defaultValue="content"
            value={activeTab}
            onValueChange={(tab) => setActiveTab(tab as ContentFormTab)}
            variant="minimal"
            className="rounded-none border-0 p-0"
        >
            <TabList className="[scrollbar-width:none] max-sm:flex-wrap max-sm:gap-0 [&::-webkit-scrollbar]:hidden">
                {tabs.map(({ value, label }) => {
                    const Icon = TAB_ICONS[value];

                    return (
                        <TabTrigger
                            key={value}
                            value={value}
                            // Below `sm` the labels fill the row or wrap, so the icons are hidden.
                            icon={
                                <Icon
                                    aria-hidden="true"
                                    className="max-sm:hidden"
                                />
                            }
                            className="outline-none focus-visible:rounded-md focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-inset max-sm:gap-1 max-sm:px-2"
                        >
                            {label}
                            {Object.keys(errorsOfTab(errors, value)).length >
                                0 && (
                                <span className="text-input-error">
                                    <CircleAlert
                                        aria-hidden="true"
                                        className="size-4"
                                    />
                                    <span className="sr-only">
                                        {t('common.has_errors')}
                                    </span>
                                </span>
                            )}
                        </TabTrigger>
                    );
                })}
            </TabList>

            <TabContent value="content" className="pb-0">
                <div className="grid gap-8 xl:grid-cols-[minmax(0,1fr)_20rem]">
                    {localePanel('content', renderContent)}
                    <div className="grid min-w-0 grid-cols-1 content-start gap-6 border-base-200 max-xl:border-t max-xl:pt-8 md:max-xl:grid-cols-2 xl:border-l xl:pl-8">
                        {side}
                    </div>
                </div>
            </TabContent>

            <TabContent value="search" className="pb-0">
                {localePanel('search', renderSearch)}
            </TabContent>

            {codeField && (
                <TabContent value="code" className="pb-0">
                    <CodeSectionInput
                        field={codeField}
                        value={code ?? ''}
                        onChange={onCodeChange}
                        error={errorsOfTab(errors, 'code').code}
                    />
                </TabContent>
            )}

            {socialTab && (
                <TabContent value="social" className="pb-0">
                    {socialTab.content}
                </TabContent>
            )}
        </TabRoot>
    );
}
