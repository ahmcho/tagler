import type { InertiaFormProps } from '@inertiajs/react';
import { SelectField } from '@/components/select-field';
import {
    FieldDescription,
    FieldError,
    FieldLabel,
} from '@/components/tailgrids/core/field';
import { Input } from '@/components/tailgrids/core/input';
import { TextField } from '@/components/tailgrids/core/text-field';
import { useTranslations } from '@/hooks/use-translations';
import { ThemeFontEnum } from '@/types/generated';

export type ThemeSettingField = {
    key: string;
    type: 'color' | 'select' | 'font';
    label: string;
    default: string;
    options: { value: string; label: string }[];
};

export type ThemeSettingsData = {
    values: Record<string, string>;
};

type Props = {
    fields: ThemeSettingField[];
    /** Labels for each ThemeFontEnum value, translated on the server. */
    fontLabels: Record<string, string>;
    form: InertiaFormProps<ThemeSettingsData>;
};

/** Setting fields only. The settings page provides the form and the buttons. */
export function ThemeSettingFields({ fields, fontLabels, form }: Props) {
    const t = useTranslations();
    // The font list is the PHP ThemeFontEnum, generated into the shared types.
    const fontOptions = Object.values(ThemeFontEnum).map((font) => ({
        value: font,
        label: fontLabels[font] ?? font,
    }));

    return (
        <>
            {fields.map((field) => {
                const error = form.errors[`values.${field.key}`];
                const value = form.data.values[field.key] ?? field.default;
                const setValue = (next: string) =>
                    form.setData('values', {
                        ...form.data.values,
                        [field.key]: next,
                    });

                if (field.type === 'font' || field.type === 'select') {
                    return (
                        <div key={field.key} className="flex flex-col gap-1.5">
                            <SelectField
                                label={field.label}
                                value={value}
                                onChange={setValue}
                                options={
                                    field.type === 'font'
                                        ? fontOptions
                                        : field.options
                                }
                            />
                            <FieldError>{error}</FieldError>
                        </div>
                    );
                }

                return (
                    <TextField
                        key={field.key}
                        value={value}
                        onChange={setValue}
                        invalid={Boolean(error)}
                        className="flex w-full flex-col gap-1.5"
                    >
                        <FieldLabel>{field.label}</FieldLabel>
                        <div className="flex items-center gap-3">
                            <input
                                type="color"
                                aria-label={t('theme.ui.color_picker', {
                                    label: field.label,
                                })}
                                value={value}
                                onChange={(event) =>
                                    setValue(event.target.value)
                                }
                                className="border-stroke h-10 w-14 cursor-pointer rounded-md border bg-transparent p-1"
                            />
                            <Input className="w-full" />
                        </div>
                        <FieldDescription>
                            {t('theme.ui.color_hint', {
                                example: field.default,
                            })}
                        </FieldDescription>
                        <FieldError>{error}</FieldError>
                    </TextField>
                );
            })}
        </>
    );
}
