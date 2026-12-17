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

/** The visit callbacks the dialog hands to `onSubmit`. */
export type SourceNameVisit = {
    preserveScroll: true;
    onSuccess: () => void;
    onError: (errors: Record<string, string>) => void;
    onFinish: () => void;
};

type Props = {
    title: string;
    submitLabel: string;
    initialName: string;
    hint: string;
    /** OK stays disabled while this is false. The server still checks the name. */
    isValid: (name: string) => boolean;
    /** Starts the visit. Pass `visit` on so a `new_name` error shows under the field and a success closes the dialog. */
    onSubmit: (name: string, visit: SourceNameVisit) => void;
    onClose: () => void;
};

/** Asks for a source name. A server error, such as a taken name, shows under the field. */
export function SourceNameDialog({
    title,
    submitLabel,
    initialName,
    hint,
    isValid,
    onSubmit,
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

                    if (!isValid(name.trim())) {
                        return;
                    }

                    setBusy(true);
                    setError(null);
                    onSubmit(name.trim(), {
                        preserveScroll: true,
                        onSuccess: onClose,
                        onError: (errors) => setError(errors.new_name ?? null),
                        onFinish: () => setBusy(false),
                    });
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
                        <FieldDescription>{hint}</FieldDescription>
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
                        disabled={busy || !isValid(name.trim())}
                    >
                        <Save className="size-4" />
                        {submitLabel}
                    </Button>
                </DialogFooter>
            </form>
        </Dialog>
    );
}
