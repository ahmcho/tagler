import { router } from '@inertiajs/react';
import { Save } from 'lucide-react';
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

type Props = {
    title: string;
    submitLabel: string;
    initialName: string;
    url: string;
    method: 'put' | 'post';
    onClose: () => void;
};

/** Asks for a new source name and sends it as `new_name`. A server error, such as a taken name, shows under the field. */
export function SourceNameDialog({
    title,
    submitLabel,
    initialName,
    url,
    method,
    onClose,
}: Props) {
    const t = useTranslations();
    const [name, setName] = useState(initialName);
    const [error, setError] = useState<string | null>(null);
    const [busy, setBusy] = useState(false);

    return (
        <Dialog isOpen onOpenChange={(open) => !open && onClose()}>
            <DialogHeader>
                <DialogTitle>{title}</DialogTitle>
            </DialogHeader>
            <form
                noValidate
                onSubmit={(event) => {
                    event.preventDefault();
                    setBusy(true);
                    setError(null);
                    router[method](
                        url,
                        { new_name: name.trim() },
                        {
                            preserveScroll: true,
                            onSuccess: onClose,
                            onError: (errors) =>
                                setError(errors.new_name ?? null),
                            onFinish: () => setBusy(false),
                        },
                    );
                }}
            >
                <DialogBody>
                    <TextField
                        value={name}
                        onChange={setName}
                        invalid={error !== null}
                        autoFocus
                        className="flex w-full flex-col gap-1.5"
                    >
                        <FieldLabel>{t('common.name')}</FieldLabel>
                        <Input className="w-full" />
                        <FieldDescription>
                            {t('common.slug_hint')}
                        </FieldDescription>
                        <FieldError>{error ?? undefined}</FieldError>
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
                        disabled={busy || name.trim() === ''}
                    >
                        <Save className="size-4" />
                        {submitLabel}
                    </Button>
                </DialogFooter>
            </form>
        </Dialog>
    );
}
