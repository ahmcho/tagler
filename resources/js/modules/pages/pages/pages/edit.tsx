import { useForm } from '@inertiajs/react';
import { FileText } from 'lucide-react';
import { ResourceEditContent } from '@/components/resource/resource-edit-content';
import { ViewOnlineButton } from '@/components/resource/view-online-button';
import { translate, useTranslations } from '@/hooks/use-translations';
import type { Translations } from '@/hooks/use-translations';
import { PreviewLinks } from '@/modules/pages/components/content-form-fields';
import type {
    PageCodeField,
    PageFormData,
    PageLayoutField,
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
import { edit, index, preview, update, viewOnline } from '@/routes/pages';

type Props = {
    parents: PageParentOption[];
    layoutField: PageLayoutField;
    codeField: PageCodeField | null;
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
    layoutField,
    codeField,
    locales,
    defaultLocale,
    revisions,
    loadedRevision,
}: Props) {
    const t = useTranslations();
    const form = useForm<PageFormData>({
        parent_id: model.parent_id,
        status: model.status,
        publish_date: model.publish_date ?? '',
        publish_time: model.publish_time ?? '',
        layout: model.layout,
        code: model.code,
        translations: model.translations,
    });

    const defaultTitle = model.translations[defaultLocale]?.title ?? '';

    return (
        <ResourceEditContent
            pageTitle={t('pages.edit_named', { title: defaultTitle })}
            footerStart={
                defaultTitle ? (
                    <ViewOnlineButton url={viewOnline.url(model.id)} />
                ) : null
            }
            model={model}
            form={form}
            storeUrl={null}
            updateUrl={update.url(model.id)}
            titles={{ create: t('pages.new'), edit: t('pages.edit') }}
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
                layoutField={layoutField}
                codeField={codeField}
                locales={locales}
                defaultLocale={defaultLocale}
                sideExtra={
                    <>
                        {' '}
                        <PreviewLinks
                            locales={locales}
                            translations={model.translations}
                            previewUrl={(code) => preview.url([model.id, code])}
                        />
                        <RevisionList
                            editUrl={edit.url(model.id)}
                            revisions={revisions}
                            openRevisionId={loadedRevision?.id ?? null}
                        />
                    </>
                }
            />
        </ResourceEditContent>
    );
}

Edit.layout = (page: Props & { translations: Translations }) => ({
    breadcrumbs: [
        {
            title: translate(page.translations, 'pages.title'),
            href: index.url(),
            icon: <FileText />,
        },
        {
            title: translate(page.translations, 'pages.edit_named', {
                title: page.model.translations[page.defaultLocale]?.title ?? '',
            }),
            href: edit.url(page.model.id),
        },
    ],
});
