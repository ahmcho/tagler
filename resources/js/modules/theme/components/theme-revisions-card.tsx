import { router } from '@inertiajs/react';
import { History } from 'lucide-react';
import { useState } from 'react';
import { ResourceConfirmDialog } from '@/components/resource/resource-confirm-dialog';
import type { PendingConfirm } from '@/components/resource/resource-confirm-dialog';
import { Button } from '@/components/tailgrids/core/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/tailgrids/core/card';
import { useAbility } from '@/hooks/use-ability';
import { useTranslations } from '@/hooks/use-translations';
import { restore } from '@/routes/themes/revisions';

export type ThemeRevisionEntry = {
    id: number;
    version: string;
    user: string | null;
    created_at: string;
};

type Props = {
    slug: string;
    revisions: ThemeRevisionEntry[];
};

/** The whole-theme revisions that a replace saves. Each one can put the whole theme back. */
export function ThemeRevisionsCard({ slug, revisions }: Props) {
    const t = useTranslations();
    const ability = useAbility();
    const [pending, setPending] = useState<PendingConfirm | null>(null);

    const confirmRestore = (revision: ThemeRevisionEntry) =>
        setPending({
            title: t('themes.theme_restore_title'),
            description: t('themes.theme_restore_description', {
                date: revision.created_at,
            }),
            confirmLabel: t('common.restore'),
            icon: <History className="size-4" />,
            tone: 'danger',
            run: (options) =>
                router.post(
                    restore.url({ slug, revision: revision.id }),
                    {},
                    { preserveScroll: true, onFinish: options.onFinish },
                ),
        });

    return (
        <>
            <Card className="mt-6">
                <CardHeader>
                    <CardTitle>{t('themes.theme_revisions')}</CardTitle>
                    <CardDescription>
                        {t('themes.theme_revisions_description')}
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    {revisions.length === 0 ? (
                        <span className="text-sm text-title-50">
                            {t('themes.no_theme_revisions')}
                        </span>
                    ) : (
                        <ul className="divide-y divide-base-200 text-sm">
                            {revisions.map((revision) => (
                                <li
                                    key={revision.id}
                                    className="flex flex-wrap items-center justify-between gap-2 py-2"
                                >
                                    <span>
                                        {revision.created_at} (v
                                        {revision.version})
                                    </span>
                                    <span className="flex items-center gap-3 text-title-50">
                                        {revision.user ?? t('common.system')}
                                        {ability('themes.import') && (
                                            <Button
                                                size="sm"
                                                appearance="outline"
                                                onPress={() =>
                                                    confirmRestore(revision)
                                                }
                                            >
                                                <History className="size-4" />
                                                {t('common.restore')}
                                            </Button>
                                        )}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    )}
                </CardContent>
            </Card>
            <ResourceConfirmDialog
                pending={pending}
                onClose={() => setPending(null)}
                onConfirm={() => {
                    pending?.run({ onFinish: () => undefined });
                    setPending(null);
                }}
            />
        </>
    );
}
