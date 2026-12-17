import { router } from '@inertiajs/react';
import { Copy } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/tailgrids/core/button';
import {
    Dialog,
    DialogBody,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/tailgrids/core/dialog';
import {
    FieldDescription,
    FieldError,
    FieldLabel,
} from '@/components/tailgrids/core/field';
import { Input } from '@/components/tailgrids/core/input';
import { TextField } from '@/components/tailgrids/core/text-field';
import { useTranslations } from '@/hooks/use-translations';
import { duplicate } from '@/routes/themes';

type Props = {
    theme: { slug: string; name: string };
    onClose: () => void;
};

/** Asks for the slug and name of a theme copy. A server error, such as a taken slug, shows under its field. */
export function ThemeDuplicateDialog({ theme, onClose }: Props) {
    const t = useTranslations();
    const [slug, setSlug] = useState(`${theme.slug}-copy`);
    const [name, setName] = useState(
        t('themes.copy_name', { name: theme.name }),
    );
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [busy, setBusy] = useState(false);

    return (
        <Dialog isOpen onOpenChange={(open) => !open && onClose()}>
            <DialogHeader>
                <DialogTitle>
                    {t('themes.duplicate_theme_title', { name: theme.name })}
                </DialogTitle>
            </DialogHeader>
            <form
                noValidate
                onSubmit={(event) => {
                    event.preventDefault();
                    setBusy(true);
                    setErrors({});
                    router.post(
                        duplicate.url(theme.slug),
                        { slug: slug.trim(), name: name.trim() },
                        {
                            preserveScroll: true,
                            onSuccess: onClose,
                            onError: setErrors,
                            onFinish: () => setBusy(false),
                        },
                    );
                }}
            >
                <DialogBody className="flex flex-col gap-4">
                    <TextField
                        value={slug}
                        onChange={setSlug}
                        invalid={errors.slug !== undefined}
                        autoFocus
                        className="flex w-full flex-col gap-1.5"
                    >
                        <FieldLabel>{t('themes.slug')}</FieldLabel>
                        <Input className="w-full" />
                        <FieldDescription>
                            {t('themes.slug_hint')}
                        </FieldDescription>
                        <FieldError>{errors.slug}</FieldError>
                    </TextField>
                    <TextField
                        value={name}
                        onChange={setName}
                        invalid={errors.name !== undefined}
                        className="flex w-full flex-col gap-1.5"
                    >
                        <FieldLabel>{t('common.name')}</FieldLabel>
                        <Input className="w-full" />
                        <FieldError>{errors.name}</FieldError>
                    </TextField>
                </DialogBody>
                <DialogFooter>
                    <Button
                        variant="primary"
                        appearance="outline"
                        type="button"
                        onPress={onClose}
                    >
                        {t('common.cancel')}
                    </Button>
                    <Button
                        variant="primary"
                        type="submit"
                        disabled={
                            busy || slug.trim() === '' || name.trim() === ''
                        }
                    >
                        <Copy className="size-4" />
                        {t('common.duplicate')}
                    </Button>
                </DialogFooter>
            </form>
        </Dialog>
    );
}
