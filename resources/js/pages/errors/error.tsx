import { Head } from '@inertiajs/react';
import ErrorLayout from '@/components/errors/error-layout';
import type { ErrorArtwork } from '@/components/errors/error-layout';
import { useTranslations } from '@/hooks/use-translations';
import error401Dark from '@/lib/error-art/401-dark.svg';
import error401 from '@/lib/error-art/401.svg';
import error403Dark from '@/lib/error-art/403-dark.svg';
import error403 from '@/lib/error-art/403.svg';
import error404Dark from '@/lib/error-art/404-dark.svg';
import error404 from '@/lib/error-art/404.svg';
import error419Dark from '@/lib/error-art/419-dark.svg';
import error419 from '@/lib/error-art/419.svg';
import error422Dark from '@/lib/error-art/422-dark.svg';
import error422 from '@/lib/error-art/422.svg';
import error500Dark from '@/lib/error-art/500-dark.svg';
import error500 from '@/lib/error-art/500.svg';

type ErrorPageProps = {
    status: number;
    /** The translated reason of a policy denial. Null shows the standard text of the status. */
    message: string | null;
};

const ARTWORK: Record<number, ErrorArtwork> = {
    401: { light: error401, dark: error401Dark },
    403: { light: error403, dark: error403Dark },
    404: { light: error404, dark: error404Dark },
    419: { light: error419, dark: error419Dark },
    422: { light: error422, dark: error422Dark },
    500: { light: error500, dark: error500Dark },
};

/** Statuses that have their own `common.errors.title_{status}` and `description_{status}` keys. */
const STATUSES_WITH_COPY = [401, 403, 404, 419, 422, 429, 500, 503];

export default function ErrorPage({ status, message }: ErrorPageProps) {
    const t = useTranslations();
    const isServerError = status >= 500;
    const copyKey = STATUSES_WITH_COPY.includes(status)
        ? String(status)
        : isServerError
          ? 'server'
          : 'client';
    const title = t(`common.errors.title_${copyKey}`, { status });

    return (
        <>
            <Head title={title} />

            <ErrorLayout
                variant={isServerError ? 'server' : 'client'}
                code={status}
                artwork={ARTWORK[status] ?? null}
                message={
                    message ?? t(`common.errors.description_${copyKey}`)
                }
            />
        </>
    );
}
