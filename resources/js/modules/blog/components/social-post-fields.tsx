import { useId } from 'react';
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

/** One linked post. A new one has no network yet. */
export type SocialPostValue = {
    network: SocialNetworkEnum | null;
    url: string;
};

type Props = {
    networks: SocialNetworkOption[];
    value: SocialPostValue;
    onChange: (value: SocialPostValue) => void;
    errors: Partial<Record<keyof SocialPostValue, string>>;
};

/** The fields of one linked post of a social network. */
export function SocialPostFields({ networks, value, onChange, errors }: Props) {
    const t = useTranslations();
    // Each linked post needs its own radio group.
    const groupName = useId();

    return (
        <div className="flex flex-col gap-6">
            <fieldset
                className="flex min-w-0 flex-col gap-1.5"
                aria-invalid={Boolean(errors.network)}
            >
                <legend className="mb-1.5 text-sm font-medium text-title-50">
                    {t('posts.social.network')}
                </legend>
                <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4">
                    {networks.map((network) => (
                        <label
                            key={network.value}
                            className="flex min-w-0 cursor-pointer items-center gap-2.5 rounded-lg border border-base-200 px-3 py-3 text-sm font-medium text-title-50 has-checked:border-primary-500 has-focus-visible:ring-4 has-focus-visible:ring-primary-500/20 sm:px-4"
                        >
                            <input
                                type="radio"
                                name={groupName}
                                value={network.value}
                                checked={value.network === network.value}
                                onChange={() =>
                                    onChange({
                                        ...value,
                                        network: network.value,
                                    })
                                }
                                className="size-4 shrink-0 accent-primary-500 outline-none"
                            />
                            <span
                                aria-hidden="true"
                                className="size-5 shrink-0 bg-current"
                                style={{
                                    mask: `url("${network.icon}") center / contain no-repeat`,
                                }}
                            />
                            <span className="truncate">{network.label}</span>
                        </label>
                    ))}
                </div>
                <ErrorMessage message={errors.network} />
            </fieldset>

            <TextField
                type="url"
                value={value.url}
                onChange={(url) => onChange({ ...value, url })}
                invalid={Boolean(errors.url)}
                disabled={value.network === null}
                className="flex w-full flex-col gap-1.5"
            >
                <FieldLabel>{t('posts.social.url')}</FieldLabel>
                <Input className="w-full" placeholder="https://" />
                <FieldDescription>
                    {t('posts.social.url_help')}
                </FieldDescription>
                <FieldError>{errors.url}</FieldError>
            </TextField>
        </div>
    );
}
