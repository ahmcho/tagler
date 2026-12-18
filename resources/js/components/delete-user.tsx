import { Form } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
import { useRef, useState } from 'react';
import ProfileController from '@/actions/Tagler/Modules/Auth/Controllers/Admin/ProfileController';
import { PasswordField } from '@/components/password-field';
import {
    Alert,
    AlertContent,
    AlertDescription,
    AlertIndicator,
    AlertTitle,
} from '@/components/tailgrids/core/alert';
import { Button } from '@/components/tailgrids/core/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/tailgrids/core/card';
import {
    Dialog,
    DialogBody,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/tailgrids/core/dialog';
import { useTranslations } from '@/hooks/use-translations';

export default function DeleteUser() {
    const t = useTranslations();
    const passwordInput = useRef<HTMLInputElement>(null);
    const [isOpen, setIsOpen] = useState<boolean>(false);

    return (
        <Card>
            <CardHeader>
                <CardTitle>{t('settings.delete_account_title')}</CardTitle>
                <CardDescription>
                    {t('settings.delete_account_description')}
                </CardDescription>
            </CardHeader>
            <CardContent>
                <Alert status="error" className="max-w-none">
                    <AlertIndicator />
                    <AlertContent>
                        <AlertTitle>
                            {t('settings.delete_account_warning_title')}
                        </AlertTitle>
                        <AlertDescription>
                            {t('settings.delete_account_warning_text')}
                        </AlertDescription>
                    </AlertContent>
                </Alert>
            </CardContent>

            <CardFooter className="flex justify-end pt-6">
                <Button
                    variant="danger"
                    onPress={() => setIsOpen(true)}
                    data-test="delete-user-button"
                >
                    <Trash2 className="size-4" />
                    {t('settings.delete_account_button')}
                </Button>
            </CardFooter>

            <Dialog isOpen={isOpen} onOpenChange={setIsOpen}>
                <DialogHeader>
                    <DialogTitle>
                        {t('settings.delete_account_confirm')}
                    </DialogTitle>
                    <DialogDescription>
                        {t('settings.delete_account_consequence')}
                    </DialogDescription>
                </DialogHeader>

                <Form
                    noValidate
                    {...ProfileController.destroy.form()}
                    options={{
                        preserveScroll: true,
                    }}
                    onError={() => passwordInput.current?.focus()}
                    onSuccess={() => setIsOpen(false)}
                    resetOnSuccess
                >
                    {({ processing, errors }) => (
                        <>
                            <DialogBody className="mt-4 mb-6">
                                <PasswordField
                                    name="password"
                                    label={t('auth.password')}
                                    inputRef={passwordInput}
                                    placeholder={t('auth.password')}
                                    autoComplete="current-password"
                                    error={errors.password}
                                />
                            </DialogBody>

                            <DialogFooter>
                                <Button
                                    type="button"
                                    appearance="outline"
                                    onPress={() => setIsOpen(false)}
                                >
                                    {t('common.cancel')}
                                </Button>
                                <Button
                                    type="submit"
                                    variant="danger"
                                    disabled={processing}
                                    pending={processing}
                                    data-test="confirm-delete-user-button"
                                >
                                    {t('settings.delete_account_button')}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </Dialog>
        </Card>
    );
}
