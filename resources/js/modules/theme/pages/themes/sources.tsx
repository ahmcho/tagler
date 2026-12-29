import { router, useForm, useHttp } from '@inertiajs/react';
import {
    Eye,
    FileCode,
    History,
    Palette,
    Plus,
    Save,
    Trash2,
} from 'lucide-react';
import { Fragment, useState } from 'react';
import type { FormEvent } from 'react';
import { CodeEditor } from '@/components/code-editor';
import type { CodeEditorMode } from '@/components/code-editor';
import { NamedIcon } from '@/components/named-icon';
import { ResourceConfirmDialog } from '@/components/resource/resource-confirm-dialog';
import type { PendingConfirm } from '@/components/resource/resource-confirm-dialog';
import { ResourcePage } from '@/components/resource/resource-page';
import { SelectField } from '@/components/select-field';
import { Button } from '@/components/tailgrids/core/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/tailgrids/core/card';
import {
    TabContent,
    TabList,
    TabRoot,
    TabTrigger,
} from '@/components/tailgrids/core/tabs';
import { translate, useTranslations } from '@/hooks/use-translations';
import type { TranslateFn, Translations } from '@/hooks/use-translations';
import type { ContentLocaleOption } from '@/modules/pages/components/content-form-fields';
import { LocaleFlag } from '@/modules/pages/components/locale-flag';
import { SourceMenu } from '@/modules/theme/components/source-menu';
import type { SourceAction } from '@/modules/theme/components/source-menu';
import { SourceNameDialog } from '@/modules/theme/components/source-name-dialog';
import { index as themesIndex } from '@/routes/themes';
import {
    destroy,
    duplicate,
    index,
    preview,
    rename,
    restore,
    update,
} from '@/routes/themes/sources';

type SourceType = 'layout' | 'partial' | 'template' | 'content' | 'asset';

type Revision = { id: number; user: string | null; created_at: string };

type SourceFile = {
    locale: string | null;
    body: string;
    exists: boolean;
    warnings: string[];
    revisions: Revision[];
};

type PreviewPage = { key: string; label: string; url: string };

type Props = {
    theme: { slug: string; name: string };
    type: SourceType;
    types: { value: SourceType; icon: string }[];
    names: string[];
    source_name: string | null;
    can_create: boolean;
    locales: ContentLocaleOption[];
    files: SourceFile[];
    preview_pages: PreviewPage[];
    translations: Translations;
};

const typeLabel = (t: TranslateFn, type: SourceType) =>
    t(`themes.types.${type}`);

const NAME_PATTERN = /^[a-z0-9][a-z0-9-]{0,63}$/;

/** As ThemePackageReader::ASSET_NAME_PATTERN: up to three folders, then a `.css` or `.js` file. */
const ASSET_NAME_PATTERN =
    /^(?:[a-z0-9][a-z0-9_-]{0,99}\/){0,3}[a-z0-9][a-z0-9_-]{0,99}\.(?:css|js)$/;

/** A copy keeps an asset's extension: `css/theme.css` gives `css/theme-copy.css`. */
const copyName = (name: string) =>
    name.replace(/(\.(?:css|js))?$/, (extension) => `-copy${extension}`);

/** A template previews on the page it renders; every other file on the homepage. */
const TEMPLATE_PREVIEW_PAGES: Record<string, string> = {
    'blog-index': 'blog',
    'blog-post': 'post',
    '404': 'not_found',
};

const defaultPreviewUrl = (
    type: SourceType,
    name: string,
    pages: PreviewPage[],
) => {
    const key =
        type === 'template' ? (TEMPLATE_PREVIEW_PAGES[name] ?? 'home') : 'home';

    return (pages.find((page) => page.key === key) ?? pages[0])?.url ?? '/';
};

const editorMode = (type: SourceType, name: string): CodeEditorMode => {
    if (type === 'content') {
        return 'html';
    }

    if (type === 'asset') {
        return name.endsWith('.js') ? 'js' : 'css';
    }

    return 'twig';
};

export default function Sources({
    theme,
    type,
    types,
    names,
    source_name: name,
    can_create,
    locales,
    files,
    preview_pages: previewPages,
}: Props) {
    const t = useTranslations();
    const [nameDialog, setNameDialog] = useState<{
        action: 'new' | 'rename' | 'duplicate';
        name: string;
    } | null>(null);
    const [pending, setPending] = useState<PendingConfirm | null>(null);
    const sourceAction = (option: string, action: SourceAction) => {
        if (action !== 'delete') {
            setNameDialog({ action, name: option });

            return;
        }

        setPending({
            title:
                type === 'content'
                    ? t('themes.delete_block_title')
                    : t('themes.delete_source_title'),
            description:
                type === 'content'
                    ? t('themes.delete_block_description', { name: option })
                    : t('themes.delete_source_description', {
                          source: `${type}/${option}`,
                      }),
            confirmLabel: t('common.delete'),
            icon: <Trash2 className="size-4" />,
            tone: 'danger',
            run: ({ onFinish }) =>
                router.delete(
                    destroy.url({ slug: theme.slug, type, name: option }),
                    { preserveScroll: true, onFinish },
                ),
        });
    };
    const visit = (nextType: SourceType, nextName?: string) =>
        router.visit(
            index.url(
                { slug: theme.slug, type: nextType },
                nextName ? { query: { name: nextName } } : undefined,
            ),
        );
    const isNameValid = (value: string) =>
        (type === 'asset' ? ASSET_NAME_PATTERN : NAME_PATTERN).test(value);
    // A name opened with New is not stored until its first save. It shows in the list so the admin sees it.
    const listedNames =
        name === null || names.includes(name) ? names : [...names, name].sort();

    return (
        <ResourcePage title={`${theme.name}: ${typeLabel(t, type)}`}>
            <div className="flex flex-wrap gap-2">
                {types.map((option) => (
                    <Button
                        key={option.value}
                        appearance={option.value === type ? 'fill' : 'outline'}
                        onPress={() => visit(option.value)}
                    >
                        <NamedIcon name={option.icon} className="size-4" />
                        {typeLabel(t, option.value)}
                    </Button>
                ))}
            </div>

            <div className="mt-6 grid gap-6 lg:grid-cols-[18rem_minmax(0,1fr)]">
                <Card className="md:min-w-0">
                    <CardHeader className="flex flex-row items-center justify-between gap-2">
                        <CardTitle>{typeLabel(t, type)}</CardTitle>
                        {can_create && (
                            <Button
                                appearance="outline"
                                className="shrink-0"
                                onPress={() =>
                                    setNameDialog({ action: 'new', name: '' })
                                }
                            >
                                <Plus className="size-4" />
                                {t('common.new')}
                            </Button>
                        )}
                    </CardHeader>
                    <CardContent className="flex flex-col gap-1">
                        {listedNames.length === 0 && (
                            <span className="text-sm text-title-50">
                                {t('themes.none_yet')}
                            </span>
                        )}
                        {listedNames.map((option) => {
                            const row = (
                                <Button
                                    variant={
                                        option === name ? 'primary' : 'ghost'
                                    }
                                    appearance={
                                        option === name ? 'fill' : 'outline'
                                    }
                                    className="justify-start"
                                    onPress={() => visit(type, option)}
                                >
                                    <FileCode className="size-4" />
                                    {option}
                                    {!names.includes(option) && (
                                        <span className="ml-auto text-xs font-normal">
                                            {t('themes.not_saved')}
                                        </span>
                                    )}
                                </Button>
                            );

                            return type !== 'template' &&
                                names.includes(option) ? (
                                <SourceMenu
                                    key={option}
                                    name={option}
                                    locked={
                                        type === 'layout' &&
                                        option === 'default'
                                    }
                                    onAction={(action) =>
                                        sourceAction(option, action)
                                    }
                                >
                                    {row}
                                </SourceMenu>
                            ) : (
                                <Fragment key={option}>{row}</Fragment>
                            );
                        })}
                    </CardContent>
                </Card>

                {name === null ? (
                    <Card>
                        <CardContent>
                            <span className="text-sm text-title-50">
                                {t('themes.pick_file')}
                            </span>
                        </CardContent>
                    </Card>
                ) : (
                    <SourceEditor
                        key={`${type}/${name}/${files.map((file) => file.revisions[0]?.id ?? 0).join('-')}`}
                        theme={theme}
                        type={type}
                        name={name}
                        canDelete={
                            can_create &&
                            !(type === 'layout' && name === 'default')
                        }
                        locales={locales}
                        files={files}
                        previewPages={previewPages}
                    />
                )}
            </div>

            {nameDialog && (
                <SourceNameDialog
                    title={
                        nameDialog.action === 'new'
                            ? t('themes.new_title', {
                                  type: typeLabel(t, type),
                              })
                            : t(`themes.${nameDialog.action}_title`, {
                                  source: `${type}/${nameDialog.name}`,
                              })
                    }
                    submitLabel={
                        {
                            new: t('common.ok'),
                            rename: t('common.rename'),
                            duplicate: t('common.duplicate'),
                        }[nameDialog.action]
                    }
                    initialName={
                        nameDialog.action === 'duplicate'
                            ? copyName(nameDialog.name)
                            : nameDialog.name
                    }
                    hint={
                        type === 'asset'
                            ? t('themes.asset_name_hint')
                            : t('common.slug_hint')
                    }
                    isValid={isNameValid}
                    onSubmit={(newName, options) => {
                        if (nameDialog.action === 'new') {
                            router.visit(
                                index.url(
                                    { slug: theme.slug, type },
                                    { query: { name: newName } },
                                ),
                                options,
                            );

                            return;
                        }

                        const route = {
                            slug: theme.slug,
                            type,
                            name: nameDialog.name,
                        };

                        if (nameDialog.action === 'rename') {
                            router.put(
                                rename.url(route),
                                { new_name: newName },
                                options,
                            );
                        } else {
                            router.post(
                                duplicate.url(route),
                                { new_name: newName },
                                options,
                            );
                        }
                    }}
                    onClose={() => setNameDialog(null)}
                />
            )}
            <ResourceConfirmDialog
                pending={pending}
                onClose={() => setPending(null)}
                onConfirm={() =>
                    pending?.run({ onFinish: () => setPending(null) })
                }
            />
        </ResourcePage>
    );
}

type SourceEditorProps = {
    theme: Props['theme'];
    type: SourceType;
    name: string;
    canDelete: boolean;
    locales: ContentLocaleOption[];
    files: SourceFile[];
    previewPages: PreviewPage[];
};

/** One source, or the locales of one content block. A new `key` loads it again after a save or restore. */
function SourceEditor({
    theme,
    type,
    name,
    canDelete,
    locales,
    files,
    previewPages,
}: SourceEditorProps) {
    const t = useTranslations();
    const isContent = type === 'content';
    const [activeLocale, setActiveLocale] = useState(files[0]?.locale ?? '');
    const [pending, setPending] = useState<PendingConfirm | null>(null);
    const form = useForm({
        body: files[0]?.body ?? '',
        bodies: Object.fromEntries(
            files.map((file) => [file.locale ?? '', file.body]),
        ),
    });
    const active =
        files.find((file) => (file.locale ?? '') === activeLocale) ?? files[0];
    const route = { slug: theme.slug, type, name };
    const localeQuery = isContent
        ? { query: { locale: activeLocale } }
        : undefined;
    const label = isContent ? `${name} (${activeLocale})` : name;
    const previewHttp = useHttp<
        { body: string; bodies: Record<string, string>; url: string },
        { url: string }
    >({ body: '', bodies: {}, url: '' });
    const [previewUrl, setPreviewUrl] = useState(() =>
        defaultPreviewUrl(type, name, previewPages),
    );

    /** The tab opens before the request, so the browser does not block it as a popup. */
    const openPreview = () => {
        const tab = window.open('', '_blank');

        if (tab) {
            tab.opener = null;
        }

        previewHttp.transform(() => ({
            body: form.data.body,
            bodies: form.data.bodies,
            url: previewUrl,
        }));
        previewHttp
            .post(preview.url(route))
            .then((response) => {
                if (tab) {
                    tab.location.href = response.url;
                }
            })
            .catch(() => tab?.close());
    };

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.transform((data) =>
            isContent ? { bodies: data.bodies } : { body: data.body },
        );
        form.put(update.url(route), { preserveScroll: true });
    };

    const confirmDelete = () =>
        setPending({
            title: t('themes.delete_file_title'),
            description: t('themes.delete_file_description', {
                source: `${type}/${label}`,
            }),
            confirmLabel: t('common.delete'),
            icon: <Trash2 className="size-4" />,
            tone: 'danger',
            run: ({ onFinish }) =>
                router.delete(destroy.url(route, localeQuery), { onFinish }),
        });

    const confirmRestore = (revision: Revision) =>
        setPending({
            title: t('themes.restore_title'),
            description: t('themes.restore_description', {
                source: `${type}/${label}`,
                date: revision.created_at,
            }),
            confirmLabel: t('common.restore'),
            icon: <History className="size-4" />,
            tone: 'default',
            run: ({ onFinish }) =>
                router.post(
                    restore.url(
                        { ...route, revision: revision.id },
                        localeQuery,
                    ),
                    {},
                    { preserveScroll: true, onFinish },
                ),
        });

    const editor = (file: SourceFile) => (
        <CodeEditor
            mode={editorMode(type, name)}
            label={isContent ? `${name} (${file.locale})` : name}
            value={
                isContent
                    ? (form.data.bodies[file.locale ?? ''] ?? '')
                    : form.data.body
            }
            onChange={(value) =>
                isContent
                    ? form.setData('bodies', {
                          ...form.data.bodies,
                          [file.locale ?? '']: value,
                      })
                    : form.setData('body', value)
            }
            hasError={form.errors.body !== undefined}
        />
    );

    return (
        <div className="flex min-w-0 flex-col gap-6">
            <Card>
                <CardHeader>
                    <CardTitle>
                        {type}/{name}
                    </CardTitle>
                    <CardDescription>
                        {files.some((file) => file.exists)
                            ? t('themes.saved_file')
                            : t('themes.new_file')}
                    </CardDescription>
                </CardHeader>

                <form noValidate onSubmit={submit}>
                    <CardContent className="flex flex-col gap-3">
                        {isContent ? (
                            <TabRoot
                                defaultValue={activeLocale}
                                value={activeLocale}
                                onValueChange={setActiveLocale}
                            >
                                <TabList>
                                    {locales.map((locale) => (
                                        <TabTrigger
                                            key={locale.code}
                                            value={locale.code}
                                        >
                                            <LocaleFlag
                                                country={locale.country}
                                                label={locale.name}
                                            />
                                            {locale.name}
                                        </TabTrigger>
                                    ))}
                                </TabList>
                                {files.map((file) => (
                                    <TabContent
                                        key={file.locale}
                                        value={file.locale ?? ''}
                                    >
                                        {editor(file)}
                                    </TabContent>
                                ))}
                            </TabRoot>
                        ) : (
                            editor(files[0])
                        )}

                        {(form.errors.body ?? form.errors.bodies) && (
                            <span
                                role="alert"
                                className="text-sm text-input-error"
                            >
                                {form.errors.body ?? form.errors.bodies}
                            </span>
                        )}
                        {active?.warnings.map((warning) => (
                            <span
                                key={warning}
                                className="text-sm text-alert-warning-title"
                            >
                                {warning}
                            </span>
                        ))}
                    </CardContent>

                    <CardFooter className="flex flex-wrap justify-end gap-2 pt-6">
                        {previewPages.length > 0 && (
                            <div className="w-full sm:w-auto sm:max-w-64 sm:min-w-40 sm:flex-1">
                                <SelectField
                                    label={t('themes.preview_on')}
                                    hideLabel
                                    value={previewUrl}
                                    onChange={setPreviewUrl}
                                    options={previewPages.map((page) => ({
                                        value: page.url,
                                        label: page.label,
                                    }))}
                                />
                            </div>
                        )}
                        <Button
                            type="button"
                            appearance="outline"
                            disabled={previewHttp.processing}
                            pending={previewHttp.processing}
                            onPress={openPreview}
                        >
                            <Eye className="size-4" />
                            {t('common.preview')}
                        </Button>
                        {canDelete && active?.exists && (
                            <Button
                                type="button"
                                variant="danger"
                                appearance="outline"
                                onPress={confirmDelete}
                            >
                                <Trash2 className="size-4" />
                                {isContent
                                    ? t('themes.delete_locale', {
                                          locale: activeLocale,
                                      })
                                    : t('common.delete')}
                            </Button>
                        )}
                        <Button
                            type="submit"
                            disabled={form.processing}
                            pending={form.processing}
                        >
                            <Save className="size-4" />
                            {t('common.save')}
                        </Button>
                    </CardFooter>
                </form>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>{t('themes.revisions')}</CardTitle>
                    <CardDescription>
                        {isContent
                            ? t('themes.revisions_locale', {
                                  locale: activeLocale,
                              })
                            : t('themes.revisions_all')}
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    {!active || active.revisions.length === 0 ? (
                        <span className="text-sm text-title-50">
                            {t('themes.no_revisions')}
                        </span>
                    ) : (
                        <ul className="divide-y divide-base-200 text-sm">
                            {active.revisions.map((revision, position) => (
                                <li
                                    key={revision.id}
                                    className="flex flex-wrap items-center justify-between gap-2 py-2"
                                >
                                    <span>
                                        {revision.created_at},{' '}
                                        {revision.user ?? t('common.system')}
                                        {position === 0 &&
                                            ` ${t('themes.current')}`}
                                    </span>
                                    {position > 0 && (
                                        <Button
                                            appearance="outline"
                                            onPress={() =>
                                                confirmRestore(revision)
                                            }
                                        >
                                            <History className="size-4" />
                                            {t('common.restore')}
                                        </Button>
                                    )}
                                </li>
                            ))}
                        </ul>
                    )}
                </CardContent>
            </Card>

            <ResourceConfirmDialog
                pending={pending}
                onClose={() => setPending(null)}
                onConfirm={() =>
                    pending?.run({ onFinish: () => setPending(null) })
                }
            />
        </div>
    );
}

Sources.layout = (page: Props) => ({
    breadcrumbs: [
        {
            title: translate(page.translations, 'themes.title'),
            href: themesIndex.url(),
            icon: <Palette />,
        },
        {
            title: translate(page.translations, 'themes.sources'),
            href: '#',
            icon: <FileCode />,
        },
    ],
});
