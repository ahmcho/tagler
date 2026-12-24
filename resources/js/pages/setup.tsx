import { Head, useForm } from '@inertiajs/react';
import { ArrowLeft, ArrowRight, Check } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import type { FormEvent } from 'react';
import SetupController from '@/actions/App/Http/Controllers/Admin/SetupController';
import { BrandMark } from '@/components/brand-mark';
import { FlashToaster } from '@/components/flash-toaster';
import { LocaleSwitcher } from '@/components/locale-switcher';
import { ModuleCards } from '@/components/module-cards';
import type { ModuleInfo } from '@/components/module-cards';
import { PasswordField } from '@/components/password-field';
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
    FieldDescription,
    FieldError,
    FieldGroup,
    FieldLabel,
} from '@/components/tailgrids/core/field';
import { Input } from '@/components/tailgrids/core/input';
import { TextField } from '@/components/tailgrids/core/text-field';
import { useTranslations } from '@/hooks/use-translations';
import { SettingFieldControl } from '@/modules/settings/components/setting-field';
import type {
    SettingField,
    SettingValue,
} from '@/modules/settings/components/setting-field';
import { SettingInputEnum } from '@/types/generated';
import { cn } from '@/utils/cn';

type Props = {
    fields: SettingField[];
    modules: ModuleInfo[];
};

type SetupFormData = {
    token: string;
    name: string;
    email: string;
    password: string;
    password_confirmation: string;
    settings: Record<string, SettingValue>;
    modules: Record<string, boolean>;
};

type Step = 'settings' | 'modules';

const STEPS: Step[] = ['settings', 'modules'];

/**
 * The first screen of a new installation. Both steps are one form that stays in the browser until "Finish", so a visitor
 * who leaves starts again.
 */
export default function Setup({ fields, modules }: Props) {
    const t = useTranslations();
    const [step, setStep] = useState<Step>('settings');
    const titleRef = useRef<HTMLHeadingElement>(null);
    const isFirstRender = useRef(true);
    const form = useForm<SetupFormData>({
        token: '',
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
        settings: Object.fromEntries(
            fields.map((field) => [
                field.key,
                field.input === SettingInputEnum.File
                    ? null
                    : String(field.value ?? ''),
            ]),
        ),
        modules: Object.fromEntries(
            modules.map((module) => [module.name, module.is_enabled]),
        ),
    });
    const errors = form.errors as Record<string, string | undefined>;

    // A new step starts at its top, for the eye and for the keyboard.
    useEffect(() => {
        if (isFirstRender.current) {
            isFirstRender.current = false;

            return;
        }

        window.scrollTo({ top: 0 });
        titleRef.current?.focus({ preventScroll: true });
    }, [step]);

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        const isLastStep = step === 'modules';

        form.post(
            isLastStep
                ? SetupController.store.url()
                : SetupController.check.url(),
            {
                forceFormData: true,
                preserveState: true,
                preserveScroll: true,
                onSuccess: () => !isLastStep && setStep('modules'),
                onError: () => setStep('settings'),
            },
        );
    };

    return (
        <main className="min-h-screen bg-background-soft-50 px-4 py-8 dark:bg-gray-900">
            <Head title={t('setup.title')} />

            <div className="mx-auto w-full max-w-3xl">
                <div className="mb-8 flex items-center justify-between gap-4">
                    <BrandMark className="min-w-0" />
                    <LocaleSwitcher />
                </div>

                <h1
                    ref={titleRef}
                    tabIndex={-1}
                    className="text-2xl font-bold text-title-50 outline-none"
                >
                    {t('setup.title')}
                </h1>
                <p className="mt-2 text-text-50">{t('setup.description')}</p>

                <ol
                    aria-label={t('setup.steps')}
                    className="my-6 flex flex-wrap gap-6"
                >
                    {STEPS.map((name, index) => {
                        const isDone = index < STEPS.indexOf(step);

                        return (
                            <li
                                key={name}
                                aria-current={
                                    name === step ? 'step' : undefined
                                }
                                className={cn(
                                    'flex items-center gap-2 text-sm font-medium',
                                    name === step
                                        ? 'text-title-50'
                                        : 'text-text-50',
                                )}
                            >
                                <span
                                    className={cn(
                                        'flex size-7 items-center justify-center rounded-full border border-base-200',
                                        (name === step || isDone) &&
                                            'border-primary-500 bg-primary-500 text-white',
                                    )}
                                >
                                    {isDone ? (
                                        <Check className="size-4" />
                                    ) : (
                                        index + 1
                                    )}
                                </span>
                                {t(`setup.step_${name}`)}
                            </li>
                        );
                    })}
                </ol>

                <form noValidate onSubmit={submit}>
                    {/* Hidden, not removed: a file input loses its file when it leaves the page. */}
                    <div hidden={step !== 'settings'} className="space-y-6">
                        <Card className="md:min-w-0">
                            <CardHeader>
                                <CardTitle>{t('setup.admin_title')}</CardTitle>
                                <CardDescription>
                                    {t('setup.admin_description')}
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="pb-5">
                                <FieldGroup>
                                    <TextField
                                        name="token"
                                        autoComplete="off"
                                        required
                                        value={form.data.token}
                                        onChange={(value) =>
                                            form.setData('token', value)
                                        }
                                        invalid={Boolean(errors.token)}
                                        className="flex w-full flex-col gap-1.5"
                                    >
                                        <FieldLabel>
                                            {t('setup.token')}
                                        </FieldLabel>
                                        <Input className="w-full" />
                                        <FieldDescription>
                                            {t('setup.token_description')}
                                        </FieldDescription>
                                        <FieldError>{errors.token}</FieldError>
                                    </TextField>
                                    <TextField
                                        name="name"
                                        autoComplete="name"
                                        required
                                        value={form.data.name}
                                        onChange={(value) =>
                                            form.setData('name', value)
                                        }
                                        invalid={Boolean(errors.name)}
                                        className="flex w-full flex-col gap-1.5"
                                    >
                                        <FieldLabel>
                                            {t('users.name')}
                                        </FieldLabel>
                                        <Input className="w-full" />
                                        <FieldError>{errors.name}</FieldError>
                                    </TextField>
                                    <TextField
                                        name="email"
                                        type="email"
                                        autoComplete="email"
                                        required
                                        value={form.data.email}
                                        onChange={(value) =>
                                            form.setData('email', value)
                                        }
                                        invalid={Boolean(errors.email)}
                                        className="flex w-full flex-col gap-1.5"
                                    >
                                        <FieldLabel>
                                            {t('users.email')}
                                        </FieldLabel>
                                        <Input className="w-full" />
                                        <FieldError>{errors.email}</FieldError>
                                    </TextField>
                                    <PasswordField
                                        name="password"
                                        label={t('users.password')}
                                        autoComplete="new-password"
                                        required
                                        value={form.data.password}
                                        onChange={(value) =>
                                            form.setData('password', value)
                                        }
                                        error={errors.password}
                                    />
                                    <PasswordField
                                        name="password_confirmation"
                                        label={t('users.password_confirmation')}
                                        autoComplete="new-password"
                                        required
                                        value={form.data.password_confirmation}
                                        onChange={(value) =>
                                            form.setData(
                                                'password_confirmation',
                                                value,
                                            )
                                        }
                                    />
                                </FieldGroup>
                            </CardContent>
                        </Card>

                        <Card className="md:min-w-0">
                            <CardHeader>
                                <CardTitle>{t('setup.app_title')}</CardTitle>
                                <CardDescription>
                                    {t('setup.app_description')}
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                <FieldGroup>
                                    {fields.map((field) => (
                                        <SettingFieldControl
                                            key={field.key}
                                            field={field}
                                            value={
                                                form.data.settings[field.key] ??
                                                null
                                            }
                                            error={
                                                errors[`settings.${field.key}`]
                                            }
                                            onChange={(value) =>
                                                form.setData('settings', {
                                                    ...form.data.settings,
                                                    [field.key]: value,
                                                })
                                            }
                                        />
                                    ))}
                                </FieldGroup>
                            </CardContent>
                            <CardFooter className="flex justify-end pt-6">
                                <Button
                                    type="submit"
                                    disabled={form.processing}
                                    pending={form.processing}
                                >
                                    {t('common.next')}
                                    <ArrowRight className="size-4" />
                                </Button>
                            </CardFooter>
                        </Card>
                    </div>

                    {step === 'modules' && (
                        <Card className="md:min-w-0">
                            <CardHeader>
                                <CardTitle>{t('setup.step_modules')}</CardTitle>
                                <CardDescription>
                                    {t('setup.modules_description')}
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                <ModuleCards
                                    modules={modules.map((module) => ({
                                        ...module,
                                        is_enabled:
                                            form.data.modules[module.name],
                                    }))}
                                    onToggle={(module, enabled) =>
                                        form.setData('modules', {
                                            ...form.data.modules,
                                            [module.name]: enabled,
                                        })
                                    }
                                />
                            </CardContent>
                            <CardFooter className="flex justify-between gap-3 pt-6">
                                <Button
                                    type="button"
                                    appearance="outline"
                                    disabled={form.processing}
                                    onPress={() => setStep('settings')}
                                >
                                    <ArrowLeft className="size-4" />
                                    {t('common.back')}
                                </Button>
                                <Button
                                    type="submit"
                                    disabled={form.processing}
                                    pending={form.processing}
                                >
                                    <Check className="size-4" />
                                    {t('setup.finish')}
                                </Button>
                            </CardFooter>
                        </Card>
                    )}
                </form>
            </div>

            <FlashToaster />
        </main>
    );
}
