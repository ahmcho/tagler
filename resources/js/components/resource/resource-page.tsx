import { Head } from '@inertiajs/react';
import type { ReactNode } from 'react';

type ResourcePageProps = {
    title: string;
    /** `false` on settings pages, because the settings layout already has the page title. */
    heading?: boolean;
    /** Buttons at the right of the title, for example "New role". The main action is the last one. */
    actions?: ReactNode;
    children: ReactNode;
};

/**
 * Shell for every resource page: the document title, the visible page
 * title, its actions and the content. Flash messages show as toasts. Breadcrumbs stay on the page as `Page.layout`.
 */
export function ResourcePage({
    title,
    heading = true,
    actions,
    children,
}: ResourcePageProps) {
    return (
        <>
            <Head title={title} />

            <div className="space-y-6">
                {(heading || actions) && (
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        {heading && (
                            <h1 className="min-w-0 text-2xl font-semibold break-words text-title-50">
                                {title}
                            </h1>
                        )}
                        {actions && (
                            <div className="flex flex-wrap items-center gap-2 sm:ml-auto">
                                {actions}
                            </div>
                        )}
                    </div>
                )}

                {children}
            </div>
        </>
    );
}
