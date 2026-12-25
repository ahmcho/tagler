import { router } from '@inertiajs/react';
import type { InertiaFormProps } from '@inertiajs/react';
import { Save, X } from 'lucide-react';
import type { FormEvent, ReactNode } from 'react';
import { Button } from '@/components/tailgrids/core/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/tailgrids/core/card';
import { FieldGroup } from '@/components/tailgrids/core/field';
import { useTranslations } from '@/hooks/use-translations';

/** Visit options passed to the Inertia request on submit. */
export type ResourceSubmitOptions = {
    preserveScroll?: boolean;
    onSuccess?: () => void;
    onFinish?: () => void;
};

/** A model from the server. A new model has no `id`, so the form creates it. */
export type ResourceFormModel = {
    id?: number | string | null;
};

export type ResourceFormChildren =
    | ReactNode
    | ((state: { isCreating: boolean }) => ReactNode);

export type ResourceFormProps<TData extends Record<string, unknown>> = {
    model: ResourceFormModel;
    form: InertiaFormProps<TData>;
    /** POST target for a new model. `null` on edit pages. */
    storeUrl: string | null;
    /** PUT target for a saved model. `null` on create pages. */
    updateUrl: string | null;
    /** Card titles, already translated. The model id picks one, for example "New role" or "Edit role". */
    titles: { create: string; edit: string };
    description?: ReactNode;
    backHref: string;
    submitOptions?: ResourceSubmitOptions;
    /** Shown at the left of the button row, for example "View online". */
    footerStart?: ReactNode;
    children: ResourceFormChildren;
};

export type ResourceContentProps<TData extends Record<string, unknown>> =
    ResourceFormProps<TData> & {
        /** Document title, for example "New role". */
        pageTitle: string;
    };

/**
 * The one create and edit form for resource pages. The model id decides the
 * mode: no id means create (POST to `storeUrl`), an id means update (PUT to
 * `updateUrl`). Fields read `isCreating` from the render function when they
 * differ between the two modes.
 */
export function ResourceForm<TData extends Record<string, unknown>>({
    model,
    form,
    storeUrl,
    updateUrl,
    titles,
    description,
    backHref,
    submitOptions,
    footerStart,
    children,
}: ResourceFormProps<TData>) {
    const t = useTranslations();
    const isCreating = !model.id;
    const url = isCreating ? storeUrl : updateUrl;

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (url === null) {
            return;
        }

        form.submit(isCreating ? 'post' : 'put', url, submitOptions);
    };

    return (
        <Card>
            <CardHeader>
                <CardTitle>
                    {isCreating ? titles.create : titles.edit}
                </CardTitle>
                {description && (
                    <CardDescription>{description}</CardDescription>
                )}
            </CardHeader>

            <form noValidate onSubmit={submit}>
                <CardContent>
                    <FieldGroup>
                        {typeof children === 'function'
                            ? children({ isCreating })
                            : children}
                    </FieldGroup>
                </CardContent>

                <CardFooter className="flex flex-wrap justify-end gap-2 pt-6">
                    {footerStart && (
                        <div className="mr-auto">{footerStart}</div>
                    )}
                    <Button
                        type="button"
                        appearance="outline"
                        onPress={() => router.visit(backHref)}
                    >
                        <X className="size-4" />
                        {t('common.back')}
                    </Button>
                    <Button
                        type="submit"
                        disabled={form.processing}
                        pending={form.processing}
                    >
                        <Save className="size-4" />
                        {isCreating ? t('common.create') : t('common.save')}
                    </Button>
                </CardFooter>
            </form>
        </Card>
    );
}
