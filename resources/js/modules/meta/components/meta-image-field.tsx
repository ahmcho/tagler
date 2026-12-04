import { useState } from 'react';
import { FieldError, FieldLabel } from '@/components/tailgrids/core/field';
import { Input } from '@/components/tailgrids/core/input';
import { TextField } from '@/components/tailgrids/core/text-field';
import { MediaPickerField } from '@/modules/media/picker';
import type { SeoMetaAutomaticImage, SeoMetaStrings } from '../types';

type Props = {
    label: string;
    /** The chosen image uuid, or null for the automatic image. */
    value: string | null;
    onChange: (uuid: string | null) => void;
    /** The image used while none is chosen. */
    automatic: SeoMetaAutomaticImage | null;
    /** Shown while no image is chosen, for example "Uses the Open Graph image". Wins over `automatic`. */
    emptyLabel?: string;
    strings: SeoMetaStrings;
    error?: string;
    /** Adds the alt text input (Open Graph only). */
    alt?: {
        value: string | null;
        onChange: (value: string | null) => void;
        /** The alt text visitors get while the field is empty. */
        fallback: string;
        error?: string;
    };
};

/**
 * An Open Graph or X image. Wraps `MediaPickerField`, so the library modal works exactly as in the editor.
 * Only images are offered; the server also refuses private, SVG and large files.
 */
export function MetaImageField({
    label,
    value,
    onChange,
    automatic,
    emptyLabel,
    strings,
    error,
    alt,
}: Props) {
    const [chosenAlt, setChosenAlt] = useState<string | null>(null);
    const placeholder = emptyLabel
        ? { url: null, label: emptyLabel }
        : automatic
          ? {
                url: automatic.url,
                label:
                    automatic.source === 'featured'
                        ? strings.image_automatic_featured
                        : strings.image_automatic_default,
            }
          : { url: null, label: strings.image_automatic_none };
    const altFallback =
        (value ? chosenAlt : automatic?.alt) || (alt?.fallback ?? '');

    return (
        <div className="flex flex-col gap-3">
            <MediaPickerField
                label={label}
                value={value}
                onChange={onChange}
                accept="image/*"
                placeholder={placeholder}
                onRecordLoad={(record) =>
                    setChosenAlt(record?.alt_text ?? null)
                }
                error={error}
            />
            {alt && (
                <TextField
                    value={alt.value ?? ''}
                    onChange={(next) => alt.onChange(next === '' ? null : next)}
                    invalid={Boolean(alt.error)}
                    className="flex w-full flex-col gap-1.5"
                >
                    <FieldLabel>{strings.og_image_alt}</FieldLabel>
                    <Input
                        className="w-full"
                        maxLength={420}
                        placeholder={altFallback}
                    />
                    <FieldError>{alt.error}</FieldError>
                </TextField>
            )}
        </div>
    );
}
