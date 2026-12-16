import { router, useForm } from '@inertiajs/react';
import { FileCode, History, Palette, Plus, Save, Trash2 } from 'lucide-react';
import { Fragment, useState } from 'react';
import type { FormEvent } from 'react';
import { CodeEditor } from '@/components/code-editor';
import { ResourceConfirmDialog } from '@/components/resource/resource-confirm-dialog';
import type { PendingConfirm } from '@/components/resource/resource-confirm-dialog';
import { ResourcePage } from '@/components/resource/resource-page';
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
    FieldDescription,
    FieldLabel,
} from '@/components/tailgrids/core/field';
import { Input } from '@/components/tailgrids/core/input';
import {
    TabContent,
    TabList,
    TabRoot,
    TabTrigger,
} from '@/components/tailgrids/core/tabs';
import { TextField } from '@/components/tailgrids/core/text-field';
import type { ContentLocaleOption } from '@/modules/pages/components/content-form-fields';
import { LocaleFlag } from '@/modules/pages/components/locale-flag';
import { ContentBlockMenu } from '@/modules/theme/components/content-block-menu';
import type { ContentBlockAction } from '@/modules/theme/components/content-block-menu';
import { SourceNameDialog } from '@/modules/theme/components/source-name-dialog';
import { index as themesIndex } from '@/routes/themes';
import {
    destroy,
    duplicate,
    index,
    rename,
    restore,
    update,
} from '@/routes/themes/sources';

type SourceType = 'layout' | 'partial' | 'template' | 'content';

type Revision = { id: number; user: string | null; created_at: string };

type SourceFile = {
    locale: string | null;
    body: string;
    exists: boolean;
    warnings: string[];
    revisions: Revision[];
};

type Props = {
    theme: { slug: string; name: string };
    type: SourceType;
    types: SourceType[];
    names: string[];
    source_name: string | null;
    can_create: boolean;
    locales: ContentLocaleOption[];
    files: SourceFile[];
};

const typeLabels: Record<SourceType, string> = {
    layout: 'Layouts',
    partial: 'Partials',
    template: 'Templates',
    content: 'Content blocks',
};

const NAME_PATTERN = /^[a-z0-9][a-z0-9-]{0,63}$/;

export default function Sources({
    theme,
    type,
    types,
    names,
    source_name: name,
    can_create,
    locales,
    files,
}: Props) {
    const [newName, setNewName] = useState('');
    const [nameDialog, setNameDialog] = useState<{
        action: 'rename' | 'duplicate';
        name: string;
    } | null>(null);
    const [pending, setPending] = useState<PendingConfirm | null>(null);
    const blockAction = (option: string, action: ContentBlockAction) => {
        if (action !== 'delete') {
            setNameDialog({ action, name: option });

            return;
        }

        setPending({
            title: 'Delete content block',
            description: `Delete content/${option} in every locale? You cannot undo this.`,
            confirmLabel: 'Delete',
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
    const newNameIsValid = NAME_PATTERN.test(newName);
    // A name opened with New is not stored until its first save. It shows in the list so the admin sees it.
    const listedNames =
        name === null || names.includes(name) ? names : [...names, name].sort();

    return (
        <ResourcePage title={`${theme.name}: ${typeLabels[type]}`}>
            <div className="flex flex-wrap gap-2">
                {types.map((option) => (
                    <Button
                        key={option}
                        appearance={option === type ? 'fill' : 'outline'}
                        onPress={() => visit(option)}
                    >
                        {typeLabels[option]}
                    </Button>
                ))}
            </div>

            <div className="mt-6 grid gap-6 lg:grid-cols-[18rem_minmax(0,1fr)]">
                <Card className="md:min-w-0">
                    <CardHeader>
                        <CardTitle>{typeLabels[type]}</CardTitle>
                    </CardHeader>
                    <CardContent className="flex flex-col gap-1">
                        {listedNames.length === 0 && (
                            <span className="text-sm text-title-50">
                                None yet.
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
                                            not saved
                                        </span>
                                    )}
                                </Button>
                            );

                            return type === 'content' &&
                                names.includes(option) ? (
                                <ContentBlockMenu
                                    key={option}
                                    name={option}
                                    onAction={(action) =>
                                        blockAction(option, action)
                                    }
                                >
                                    {row}
                                </ContentBlockMenu>
                            ) : (
                                <Fragment key={option}>{row}</Fragment>
                            );
                        })}
                        {can_create && (
                            <form
                                noValidate
                                className="mt-4 flex min-w-0 flex-col gap-2"
                                onSubmit={(event) => {
                                    event.preventDefault();

                                    if (newNameIsValid) {
                                        visit(type, newName);
                                    }
                                }}
                            >
                                <TextField
                                    value={newName}
                                    onChange={setNewName}
                                    className="flex flex-col gap-1.5"
                                >
                                    <FieldLabel>New name</FieldLabel>
                                    <Input className="w-full" />
                                    <FieldDescription>
                                        Lowercase letters, digits and dashes.
                                    </FieldDescription>
                                </TextField>
                                <Button
                                    type="submit"
                                    appearance="outline"
                                    disabled={!newNameIsValid}
                                >
                                    <Plus className="size-4" />
                                    New
                                </Button>
                            </form>
                        )}
                    </CardContent>
                </Card>

                {name === null ? (
                    <Card>
                        <CardContent>
                            <span className="text-sm text-title-50">
                                Pick a file on the left or make a new one.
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
                    />
                )}
            </div>

            {nameDialog && (
                <SourceNameDialog
                    title={
                        nameDialog.action === 'rename'
                            ? `Rename content/${nameDialog.name}`
                            : `Duplicate content/${nameDialog.name}`
                    }
                    submitLabel={
                        nameDialog.action === 'rename' ? 'Rename' : 'Duplicate'
                    }
                    initialName={
                        nameDialog.action === 'rename'
                            ? nameDialog.name
                            : `${nameDialog.name}-copy`
                    }
                    url={(nameDialog.action === 'rename'
                        ? rename
                        : duplicate
                    ).url({ slug: theme.slug, type, name: nameDialog.name })}
                    method={nameDialog.action === 'rename' ? 'put' : 'post'}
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
};

/** One source, or the locales of one content block. A new `key` loads it again after a save or restore. */
function SourceEditor({
    theme,
    type,
    name,
    canDelete,
    locales,
    files,
}: SourceEditorProps) {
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

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.transform((data) =>
            isContent ? { bodies: data.bodies } : { body: data.body },
        );
        form.put(update.url(route), { preserveScroll: true });
    };

    const confirmDelete = () =>
        setPending({
            title: 'Delete file',
            description: `Delete ${type}/${label}? You cannot undo this.`,
            confirmLabel: 'Delete',
            icon: <Trash2 className="size-4" />,
            tone: 'danger',
            run: ({ onFinish }) =>
                router.delete(destroy.url(route, localeQuery), { onFinish }),
        });

    const confirmRestore = (revision: Revision) =>
        setPending({
            title: 'Restore revision',
            description: `Put back ${type}/${label} as saved on ${revision.created_at}? The current text is kept as a new revision.`,
            confirmLabel: 'Restore',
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
            mode={isContent ? 'html' : 'twig'}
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
                            ? 'Saved files keep their last revisions.'
                            : 'New file. The first save creates it.'}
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
                        {canDelete && active?.exists && (
                            <Button
                                type="button"
                                variant="danger"
                                appearance="outline"
                                onPress={confirmDelete}
                            >
                                <Trash2 className="size-4" />
                                {isContent
                                    ? `Delete ${activeLocale}`
                                    : 'Delete'}
                            </Button>
                        )}
                        <Button
                            type="submit"
                            disabled={form.processing}
                            pending={form.processing}
                        >
                            <Save className="size-4" />
                            Save
                        </Button>
                    </CardFooter>
                </form>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Revisions</CardTitle>
                    <CardDescription>
                        {isContent
                            ? `Saved versions of the ${activeLocale} text, newest first.`
                            : 'Saved versions, newest first.'}
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    {!active || active.revisions.length === 0 ? (
                        <span className="text-sm text-title-50">
                            No revisions yet.
                        </span>
                    ) : (
                        <ul className="divide-stroke divide-y text-sm">
                            {active.revisions.map((revision, position) => (
                                <li
                                    key={revision.id}
                                    className="flex flex-wrap items-center justify-between gap-2 py-2"
                                >
                                    <span>
                                        {revision.created_at},{' '}
                                        {revision.user ?? 'System'}
                                        {position === 0 && ' (current)'}
                                    </span>
                                    {position > 0 && (
                                        <Button
                                            appearance="outline"
                                            onPress={() =>
                                                confirmRestore(revision)
                                            }
                                        >
                                            <History className="size-4" />
                                            Restore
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

Sources.layout = {
    breadcrumbs: [
        {
            title: 'Themes',
            href: themesIndex.url(),
            icon: <Palette />,
        },
        {
            title: 'Sources',
            href: '#',
            icon: <FileCode />,
        },
    ],
};
