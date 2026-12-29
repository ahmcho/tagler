import type { ReactNode } from 'react';
import {
    Card,
    CardContent,
    CardHeader,
    CardTitle,
} from '@/components/tailgrids/core/card';
import { useTranslations } from '@/hooks/use-translations';

export type ResourceDetailItem = {
    label: string;
    value: ReactNode;
};

export type ResourceDetailsProps = {
    /** Heading on the left of the card. Defaults to the translated "Details". */
    title?: string;
    items: ResourceDetailItem[];
    /** Buttons on the right of the heading. They stack below the heading on narrow screens. */
    actions?: ReactNode;
};

/**
 * A read-only vertical list of label and value pairs for show pages. Use it
 * for single records. Use `DataTable` for rows of records.
 */
export function ResourceDetails({
    title,
    items,
    actions,
}: ResourceDetailsProps) {
    const t = useTranslations();

    return (
        <Card>
            <CardHeader>
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <CardTitle>{title ?? t('common.details')}</CardTitle>

                    {actions && <div className="min-w-0">{actions}</div>}
                </div>
            </CardHeader>

            <CardContent>
                <dl className="divide-y divide-base-200">
                    {items.map((item) => (
                        <div
                            key={item.label}
                            className="flex items-start gap-5 py-2.5 first:pt-0 last:pb-0"
                        >
                            <dt className="w-1/2 text-sm text-text-100 sm:w-1/3">
                                {item.label}
                            </dt>
                            <dd className="w-1/2 text-sm text-text-50 sm:w-2/3">
                                {item.value}
                            </dd>
                        </div>
                    ))}
                </dl>
            </CardContent>
        </Card>
    );
}
