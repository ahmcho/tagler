import { Close } from '@tailgrids/icons';
import { useState } from 'react';
import { Button as AriaButton } from 'react-aria-components';
import { SearchableList } from '@/components/searchable-list';
import type { SelectOption } from '@/components/searchable-list';
import type { SearchPage } from '@/hooks/use-search';
import { useTranslations } from '@/hooks/use-translations';

type SearchableMultiListProps = {
    inputId: string;
    placeholder: string;
    loadingMessage: string;
    noOptionsMessage: string;
    loadOptions: (inputValue: string, page: number) => Promise<SearchPage>;
    value: SelectOption[];
    onChange: (options: SelectOption[]) => void;
    isDisabled?: boolean;
    hasError?: boolean;
};

/**
 * Async multi-select. The search box is a `SearchableList`: a pick adds the option as a chip and the box starts empty
 * again. Options already picked do not show in the results.
 */
export function SearchableMultiList({
    value,
    onChange,
    loadOptions,
    isDisabled,
    ...listProps
}: SearchableMultiListProps) {
    const t = useTranslations();
    const [pickCount, setPickCount] = useState(0);

    async function loadUnpicked(
        inputValue: string,
        page: number,
    ): Promise<SearchPage> {
        const result = await loadOptions(inputValue, page);

        return {
            ...result,
            options: result.options.filter(
                (option) =>
                    !value.some((picked) => picked.value === option.value),
            ),
        };
    }

    return (
        <div className="flex flex-col gap-2">
            <SearchableList
                key={pickCount}
                {...listProps}
                isDisabled={isDisabled}
                loadOptions={loadUnpicked}
                value={null}
                onChange={(option) => {
                    if (option) {
                        onChange([...value, option]);
                        setPickCount((count) => count + 1);
                    }
                }}
            />
            {value.length > 0 && (
                <ul className="flex flex-wrap gap-2">
                    {value.map((option) => (
                        <li
                            key={option.value}
                            className="inline-flex items-center gap-1 rounded-full border border-base-300 py-1 pr-1 pl-3 text-sm text-title-50"
                        >
                            {option.label}
                            <AriaButton
                                aria-label={t('common.remove_named', {
                                    name: option.label,
                                })}
                                isDisabled={isDisabled}
                                onPress={() =>
                                    onChange(
                                        value.filter(
                                            (picked) =>
                                                picked.value !== option.value,
                                        ),
                                    )
                                }
                                className="flex size-6 items-center justify-center rounded-full text-text-100 outline-none hover:text-title-50 focus-visible:ring-2 focus-visible:ring-primary-500 [&>svg]:size-3.5"
                            >
                                <Close />
                            </AriaButton>
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}
