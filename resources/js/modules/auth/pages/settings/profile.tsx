import { Form, Head, Link, usePage } from '@inertiajs/react';
import { Save, Settings } from 'lucide-react';
import { useState } from 'react';
import { TextArea } from 'react-aria-components';
import ProfileController from '@/actions/App/Modules/Auth/Controllers/ProfileController';
import DeleteUser from '@/components/delete-user';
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
import { MediaPickerField } from '@/modules/media/picker';
import { LocaleFlag } from '@/modules/pages/components/locale-flag';
import { edit } from '@/routes/profile';
import { send } from '@/routes/verification';

type ProfileLocale = { code: string; name: string; country: string | null };

type ProfileStrings = {
    avatar: string;
    avatar_description: string;
    bio: string;
    bio_description: string;
    bio_counter: string;
};

type Props = {
    mustVerifyEmail: boolean;
    /** Uuid of the avatar, or null when none is set or it is no longer public. */
    avatar: string | null;
    /** The bio by locale code. A locale without a bio is missing. */
    bio: Record<string, string>;
    bioMaxLength: number;
    locales: ProfileLocale[];
    strings: ProfileStrings;
};

/** A plain-text bio for one locale, with a character counter. */
function BioField({
    locale,
    defaultValue,
    maxLength,
    error,
    strings,
}: {
    locale: ProfileLocale;
    defaultValue: string;
    maxLength: number;
    error?: string;
    strings: ProfileStrings;
}) {
    const [value, setValue] = useState(defaultValue);

    return (
        <TextField
            name={`bio[${locale.code}]`}
            value={value}
            onChange={setValue}
            invalid={Boolean(error)}
            className="flex w-full flex-col gap-1.5"
        >
            <FieldLabel className="flex items-center gap-2">
                <LocaleFlag country={locale.country} label={locale.name} />
                {strings.bio} ({locale.name})
            </FieldLabel>
            <TextArea
                rows={4}
                maxLength={maxLength}
                className="w-full max-w-full resize-y rounded-lg border border-base-300 bg-input-background px-4 py-2.5 text-title-50 outline-none placeholder:text-input-placeholder-text focus:border-input-primary-focus-border focus:ring-4 focus:ring-input-primary-focus-border/20 data-invalid:border-input-error-focus-border data-invalid:focus:ring-input-error-focus-border/20"
            />
            <FieldDescription>
                {strings.bio_counter
                    .replace(':count', String(Array.from(value).length))
                    .replace(':max', String(maxLength))}
            </FieldDescription>
            <FieldError>{error}</FieldError>
        </TextField>
    );
}

export default function Profile({
    mustVerifyEmail,
    avatar: initialAvatar,
    bio,
    bioMaxLength,
    locales,
    strings,
}: Props) {
    const { auth } = usePage().props;
    const [avatar, setAvatar] = useState(initialAvatar);
    const isEmailUnverified =
        mustVerifyEmail && auth.user.email_verified_at === null;

    return (
        <>
            <Head title="Profile settings" />

            <div className="space-y-6">
                <Card>
                    <CardHeader>
                        <CardTitle>Profile information</CardTitle>
                        <CardDescription>
                            Update your name, email address, avatar and bio
                        </CardDescription>
                    </CardHeader>

                    <Form
                        noValidate
                        {...ProfileController.update.form()}
                        options={{
                            preserveScroll: true,
                        }}
                    >
                        {({ processing, errors }) => (
                            <>
                                <CardContent>
                                    <FieldGroup>
                                        <TextField
                                            name="name"
                                            defaultValue={auth.user.name}
                                            required
                                            autoComplete="name"
                                            invalid={Boolean(errors.name)}
                                            className="flex w-full flex-col gap-1.5"
                                        >
                                            <FieldLabel>Name</FieldLabel>
                                            <Input className="w-full" />
                                            <FieldError>
                                                {errors.name}
                                            </FieldError>
                                        </TextField>

                                        <TextField
                                            name="email"
                                            type="email"
                                            defaultValue={auth.user.email}
                                            required
                                            autoComplete="username"
                                            invalid={Boolean(errors.email)}
                                            className="flex w-full flex-col gap-1.5"
                                        >
                                            <FieldLabel>
                                                Email address
                                            </FieldLabel>
                                            <Input className="w-full" />
                                            {isEmailUnverified && (
                                                <FieldDescription>
                                                    Your email address is
                                                    unverified.{' '}
                                                    <Link
                                                        href={send()}
                                                        as="button"
                                                        className="font-medium text-primary-500 hover:text-primary-600"
                                                    >
                                                        Resend the verification
                                                        email.
                                                    </Link>
                                                </FieldDescription>
                                            )}
                                            <FieldError>
                                                {errors.email}
                                            </FieldError>
                                        </TextField>

                                        <input
                                            type="hidden"
                                            name="avatar"
                                            value={avatar ?? ''}
                                        />
                                        <MediaPickerField
                                            label={strings.avatar}
                                            value={avatar}
                                            onChange={setAvatar}
                                            accept="image/*"
                                            description={
                                                strings.avatar_description
                                            }
                                            error={errors.avatar}
                                        />

                                        <p className="text-sm text-text-100">
                                            {strings.bio_description}
                                        </p>
                                        {locales.map((locale) => (
                                            <BioField
                                                key={locale.code}
                                                locale={locale}
                                                defaultValue={
                                                    bio[locale.code] ?? ''
                                                }
                                                maxLength={bioMaxLength}
                                                error={
                                                    errors[`bio.${locale.code}`]
                                                }
                                                strings={strings}
                                            />
                                        ))}
                                    </FieldGroup>
                                </CardContent>

                                <CardFooter className="flex justify-end pt-6">
                                    <Button
                                        type="submit"
                                        disabled={processing}
                                        pending={processing}
                                        data-test="update-profile-button"
                                    >
                                        <Save className="size-4" />
                                        Save
                                    </Button>
                                </CardFooter>
                            </>
                        )}
                    </Form>
                </Card>

                <DeleteUser />
            </div>
        </>
    );
}

Profile.layout = {
    breadcrumbs: [
        {
            title: 'Profile settings',
            href: edit().url,
            icon: <Settings />,
        },
    ],
};
