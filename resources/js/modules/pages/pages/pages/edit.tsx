import { useForm } from '@inertiajs/react';
import { FileText } from 'lucide-react';
import { ResourceEditContent } from '@/components/resource/resource-edit-content';
import { FieldLabel } from '@/components/tailgrids/core/field';
import type {
    PageFormData,
    PageLocaleOption,
    PageParentOption,
} from '@/modules/pages/components/page-form';
import { PageFields } from '@/modules/pages/components/page-form';
import {
    RevisionList,
    RevisionNotice,
} from '@/modules/pages/components/revision-history';
import type {
    LoadedRevision,
    Revision,
} from '@/modules/pages/components/revision-history';
import { edit, index, preview, update } from '@/routes/pages';

type Props = {
    parents: PageParentOption[];
    locales: PageLocaleOption[];
    defaultLocale: string;
    model: PageFormData & { id: number };
    revisions: Revision[];
    loadedRevision: LoadedRevision;
};

/**
 * The form is keyed by the open revision. Opening another revision gives the
 * form new starting values, so it must remount.
 */
export default function Edit(props: Props) {
    return <EditForm key={props.loadedRevision?.id ?? 'current'} {...props} />;
}

function EditForm({
    model,
    parents,
    locales,
    defaultLocale,
    revisions,
    loadedRevision,
}: Props) {
    const form = useForm<PageFormData>({
        parent_id: model.parent_id,
        status: model.status,
        publish_date: model.publish_date ?? '',
        publish_time: model.publish_time ?? '',
        layout: model.layout,
        theme_layout: model.theme_layout,
        translations: model.translations,
    });

    const defaultTitle = model.translations[defaultLocale]?.title ?? '';

    return (
        <ResourceEditContent
            pageTitle={`Edit page ${defaultTitle}`}
            model={model}
            form={form}
            storeUrl={null}
            updateUrl={update.url(model.id)}
            resourceName="page"
            backHref={index.url()}
        >
            {loadedRevision && (
                <RevisionNotice
                    editUrl={edit.url(model.id)}
                    createdAt={loadedRevision.created_at}
                />
            )}

            <PageFields
                form={form}
                parents={parents}
                locales={locales}
                defaultLocale={defaultLocale}
            />

            <PreviewLinks
                pageId={model.id}
                locales={locales}
                translations={model.translations}
            />

            <RevisionList
                editUrl={edit.url(model.id)}
                revisions={revisions}
                openRevisionId={loadedRevision?.id ?? null}
            />
        </ResourceEditContent>
    );
}

/** Previews show the saved version of each locale, not the unsaved form. */
function PreviewLinks({
    pageId,
    locales,
    translations,
}: {
    pageId: number;
    locales: PageLocaleOption[];
    translations: PageFormData['translations'];
}) {
    const savable = locales.filter((locale) => translations[locale.code]?.slug);

    if (savable.length === 0) {
        return null;
    }

    return (
        <div className="flex flex-col gap-2">
            <FieldLabel>Preview the saved version</FieldLabel>
            <div className="flex flex-wrap gap-4 text-sm">
                {savable.map((locale) => (
                    <a
                        key={locale.code}
                        href={preview.url([pageId, locale.code])}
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

Edit.layout = (page: Props) => ({
    breadcrumbs: [
        {
            title: 'Pages',
            href: index.url(),
            icon: <FileText />,
        },
        {
            title: `Edit page ${page.model.translations[page.defaultLocale]?.title ?? ''}`,
            href: edit.url(page.model.id),
        },
    ],
});
