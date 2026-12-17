import { router } from '@inertiajs/react';
import { RefreshCw, Upload } from 'lucide-react';
import { useRef, useState } from 'react';
import { showToast } from '@/components/flash-toaster';
import { ResourceConfirmDialog } from '@/components/resource/resource-confirm-dialog';
import type { PendingConfirm } from '@/components/resource/resource-confirm-dialog';
import { Button } from '@/components/tailgrids/core/button';
import { useTranslations } from '@/hooks/use-translations';
import { importMethod } from '@/routes/themes';

/**
 * Uploads a theme zip. When a theme with the same slug exists, the server answers with a `replace` error; the
 * user confirms and the same file is sent again with `replace`.
 */
export function ThemeImportButton() {
    const t = useTranslations();
    const input = useRef<HTMLInputElement>(null);
    const [busy, setBusy] = useState(false);
    const [pending, setPending] = useState<PendingConfirm | null>(null);

    function upload(file: File, replace: boolean) {
        setBusy(true);
        router.post(
            importMethod.url(),
            { file, replace },
            {
                forceFormData: true,
                preserveScroll: true,
                onError: (errors) => {
                    if (errors.replace) {
                        setPending({
                            title: t('themes.replace_title'),
                            description: t('themes.replace_description', {
                                message: errors.replace,
                            }),
                            confirmLabel: t('themes.replace'),
                            icon: <RefreshCw className="size-4" />,
                            tone: 'danger',
                            run: () => upload(file, true),
                        });

                        return;
                    }

                    showToast({
                        status: 'error',
                        message: errors.file ?? Object.values(errors)[0],
                    });
                },
                onFinish: () => setBusy(false),
            },
        );
    }

    return (
        <>
            <input
                ref={input}
                type="file"
                accept=".zip,application/zip"
                className="sr-only"
                tabIndex={-1}
                aria-hidden="true"
                onChange={(event) => {
                    const file = event.target.files?.[0];
                    event.target.value = '';

                    if (file) {
                        upload(file, false);
                    }
                }}
            />
            <Button
                variant="primary"
                onPress={() => input.current?.click()}
                disabled={busy}
                className="gap-2"
            >
                <Upload className="size-4" />
                {busy ? t('themes.importing') : t('themes.import')}
            </Button>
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
