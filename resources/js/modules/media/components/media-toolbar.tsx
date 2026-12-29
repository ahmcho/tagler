import {
    Check,
    FolderPlus,
    Search,
    SlidersHorizontal,
    Trash2,
} from 'lucide-react';
import { Menu, Popover } from 'react-aria-components';
import { menuContentClassName } from '@/components/data-table-menu';
import { Button } from '@/components/tailgrids/core/button';
import {
    DropdownMenu,
    DropdownMenuHeader,
    DropdownMenuItem,
    DropdownMenuSection,
    DropdownMenuSeparator,
} from '@/components/tailgrids/core/dropdown';
import {
    InputGroup,
    InputGroupAddon,
    InputGroupInput,
} from '@/components/tailgrids/core/input-group';
import {
    ScrollArea,
    ScrollAreaViewport,
    ScrollBar,
} from '@/components/tailgrids/core/scroll-area';
import { TextField } from '@/components/tailgrids/core/text-field';
import { useTranslations } from '@/hooks/use-translations';
import { cn } from '@/utils/cn';
import { MEDIA_CATEGORIES } from '../lib/format';
import type {
    MediaCategory,
    MediaFolderFilter,
    MediaSort,
    MediaUploadLimits,
} from '../types';
import { MediaUploadButton } from './media-upload-button';

/** Sort choices with the translation keys of their labels. */
const SORT_OPTIONS: { value: MediaSort; label: string }[] = [
    { value: 'created_desc', label: 'media.sort.created_desc' },
    { value: 'created_asc', label: 'media.sort.created_asc' },
    { value: 'name_asc', label: 'media.sort.name_asc' },
    { value: 'name_desc', label: 'media.sort.name_desc' },
    { value: 'size_desc', label: 'media.sort.size_desc' },
    { value: 'size_asc', label: 'media.sort.size_asc' },
];

type SearchProps = {
    search: string;
    onSearch: (search: string) => void;
    onSubmit?: () => void;
};

/** Search field in an input group, 44px high and 300px wide, as in the design. */
export function MediaSearchField({ search, onSearch, onSubmit }: SearchProps) {
    const t = useTranslations();

    return (
        <div className="min-w-0 flex-1 xl:w-[300px] xl:flex-none">
            <TextField
                aria-label={t('common.search')}
                value={search}
                onChange={onSearch}
                className="w-full"
            >
                <InputGroup className="h-11">
                    <InputGroupAddon>
                        <Search className="size-5 text-text-100" />
                    </InputGroupAddon>
                    <InputGroupInput
                        placeholder={t('common.search_placeholder')}
                        className="h-11"
                        onKeyDown={(event) => {
                            if (event.key === 'Enter' && onSubmit) {
                                event.preventDefault();
                                onSubmit();
                            }
                        }}
                    />
                </InputGroup>
            </TextField>
        </div>
    );
}

type UploadProps = {
    limits: MediaUploadLimits;
    folder: MediaFolderFilter;
    canUpload: boolean;
    onUploaded: () => void;
};

/** Upload button, 44px high, as in the design. */
export function MediaUploadAction({
    limits,
    folder,
    canUpload,
    onUploaded,
}: UploadProps) {
    if (!canUpload) {
        return null;
    }

    return (
        <MediaUploadButton
            limits={limits}
            folder={folder}
            onUploaded={onUploaded}
        />
    );
}

type ToolsProps = {
    sort: MediaSort;
    category: MediaCategory | null;
    trashed: boolean;
    canCreateFolder: boolean;
    onSort: (sort: MediaSort) => void;
    onCategory: (category: MediaCategory | null) => void;
    onToggleTrash: () => void;
    onNewFolder: () => void;
};

const ALL_TYPES_KEY = '__all__';

const menuItemClassName =
    'cursor-pointer gap-3 rounded-lg px-3 py-2 text-sm text-text-50 focus:text-title-50';

function OptionCheck({ selected }: { selected: boolean }) {
    return (
        <Check
            aria-hidden
            className={cn(
                'size-4 shrink-0 text-primary-500',
                !selected && 'invisible',
            )}
        />
    );
}

/** Category, sort, trash and new folder for the library listing. Type and sort sit in one options menu. */
export function MediaLibraryTools({
    sort,
    category,
    trashed,
    canCreateFolder,
    onSort,
    onCategory,
    onToggleTrash,
    onNewFolder,
}: ToolsProps) {
    const t = useTranslations();

    return (
        <div className="flex w-full items-center justify-between gap-3 md:w-auto md:justify-start">
            <DropdownMenu>
                <Button
                    variant="primary"
                    appearance="outline"
                    iconOnly
                    aria-label={t('media.view_sort_options')}
                    className="shrink-0"
                >
                    <SlidersHorizontal className="size-5" />
                </Button>
                <Popover
                    placement="bottom end"
                    className={cn(
                        'rounded-lg border border-base-200 bg-dropdown-background',
                        menuContentClassName,
                    )}
                >
                    <ScrollArea className="h-72">
                        <ScrollAreaViewport>
                            <Menu className="outline-hidden">
                                <DropdownMenuSection>
                                    <DropdownMenuHeader>
                                        {t('media.type')}
                                    </DropdownMenuHeader>
                                    <DropdownMenuItem
                                        id={ALL_TYPES_KEY}
                                        textValue={t('media.all_types')}
                                        className={menuItemClassName}
                                        onAction={() => onCategory(null)}
                                    >
                                        <OptionCheck
                                            selected={category === null}
                                        />
                                        <span>{t('media.all_types')}</span>
                                    </DropdownMenuItem>
                                    {MEDIA_CATEGORIES.map((option) => (
                                        <DropdownMenuItem
                                            key={option.value}
                                            id={option.value}
                                            textValue={t(option.label)}
                                            className={menuItemClassName}
                                            onAction={() =>
                                                onCategory(option.value)
                                            }
                                        >
                                            <OptionCheck
                                                selected={
                                                    category === option.value
                                                }
                                            />
                                            <span>{t(option.label)}</span>
                                        </DropdownMenuItem>
                                    ))}
                                </DropdownMenuSection>
                                <DropdownMenuSeparator />
                                <DropdownMenuSection>
                                    <DropdownMenuHeader>
                                        {t('media.sort_by')}
                                    </DropdownMenuHeader>
                                    {SORT_OPTIONS.map((option) => (
                                        <DropdownMenuItem
                                            key={option.value}
                                            id={option.value}
                                            textValue={t(option.label)}
                                            className={menuItemClassName}
                                            onAction={() =>
                                                onSort(option.value)
                                            }
                                        >
                                            <OptionCheck
                                                selected={sort === option.value}
                                            />
                                            <span>{t(option.label)}</span>
                                        </DropdownMenuItem>
                                    ))}
                                </DropdownMenuSection>
                            </Menu>
                        </ScrollAreaViewport>
                        <ScrollBar />
                    </ScrollArea>
                </Popover>
            </DropdownMenu>
            <Button
                variant="primary"
                appearance={trashed ? 'fill' : 'outline'}
                onPress={onToggleTrash}
                aria-pressed={trashed}
                className="h-11 shrink-0 whitespace-nowrap"
            >
                <Trash2 className="size-4" />
                {trashed ? t('media.back_to_library') : t('media.trash')}
            </Button>
            {canCreateFolder && !trashed && (
                <Button
                    variant="primary"
                    appearance="outline"
                    onPress={onNewFolder}
                    className="h-11 shrink-0 whitespace-nowrap"
                >
                    <FolderPlus className="size-4" />
                    {t('media.new_folder')}
                </Button>
            )}
        </div>
    );
}
