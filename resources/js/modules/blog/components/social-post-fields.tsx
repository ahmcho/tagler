import {
    FieldDescription,
    FieldError,
    FieldLabel,
} from '@/components/tailgrids/core/field';
import { Input } from '@/components/tailgrids/core/input';
import { TextField } from '@/components/tailgrids/core/text-field';
import { useTranslations } from '@/hooks/use-translations';
import { ErrorMessage } from '@/modules/pages/components/content-form-fields';
import type { SocialNetworkEnum } from '@/types/generated';

/** One network the server offers. The icon is the public path of a one-colour SVG file. */
export type SocialNetworkOption = {
    value: SocialNetworkEnum;
    label: string;
    icon: string;
};

type SocialPostValues = {
    social_network: SocialNetworkEnum | null;
    social_url: string;
};

type Props = {
    networks: SocialNetworkOption[];
    value: SocialPostValues;
    onChange: (value: SocialPostValues) => void;
    errors: Partial<Record<keyof SocialPostValues, string>>;
};

/** The linked post of a social network. "None" removes the link. */
export function SocialPostFields({ networks, value, onChange, errors }: Props) {
    const t = useTranslations();
    const options: {
        value: SocialNetworkEnum | null;
        label: string;
        icon?: string;
    }[] = [{ value: null, label: t('posts.social.none') }, ...networks];

    return (
        <div className="flex flex-col gap-6">
            <p className="text-sm text-title-50">{t('posts.social.help')}</p>

            <fieldset
                className="flex min-w-0 flex-col gap-1.5"
                aria-invalid={Boolean(errors.social_network)}
            >
                <legend className="mb-1.5 text-sm font-medium text-title-50">
                    {t('posts.social.network')}
                </legend>
                <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4">
                    {options.map((option) => (
                        <label
                            key={option.value ?? 'none'}
                            className="flex min-w-0 cursor-pointer items-center gap-2.5 rounded-lg border border-base-200 px-3 py-3 text-sm font-medium text-title-50 has-checked:border-primary-500 has-focus-visible:ring-4 has-focus-visible:ring-primary-500/20 sm:px-4"
                        >
                            <input
                                type="radio"
                                name="social_network"
                                value={option.value ?? ''}
                                checked={value.social_network === option.value}
                                onChange={() =>
                                    onChange({
                                        social_network: option.value,
                                        social_url: option.value
                                            ? value.social_url
                                            : '',
                                    })
                                }
                                className="size-4 shrink-0 accent-primary-500 outline-none"
                            />
                            {option.icon && (
                                <span
                                    aria-hidden="true"
                                    className="size-5 shrink-0 bg-current"
                                    style={{
                                        mask: `url("${option.icon}") center / contain no-repeat`,
                                    }}
                                />
                            )}
                            <span className="truncate">{option.label}</span>
                        </label>
                    ))}
                </div>
                <ErrorMessage message={errors.social_network} />
            </fieldset>

            <TextField
                type="url"
                value={value.social_url}
                onChange={(url) => onChange({ ...value, social_url: url })}
                invalid={Boolean(errors.social_url)}
                disabled={value.social_network === null}
                className="flex w-full flex-col gap-1.5"
            >
                <FieldLabel>{t('posts.social.url')}</FieldLabel>
                <Input className="w-full" placeholder="https://" />
                <FieldDescription>
                    {t('posts.social.url_help')}
                </FieldDescription>
                <FieldError>{errors.social_url}</FieldError>
            </TextField>
        </div>
    );
}
