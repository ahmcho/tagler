import { FileImage } from '@tailgrids/icons';
import { useEffect, useEffectEvent, useState } from 'react';
import { Button } from '@/components/tailgrids/core/button';
import {
    FieldDescription,
    FieldLabel,
} from '@/components/tailgrids/core/field';
import { useTranslations } from '@/hooks/use-translations';
import { mediaApi } from '../api/media-api';
import type { MediaRecord } from '../types';
import { MediaLibraryPicker } from './media-library-picker';

type Props = {
    label: string;
    /** Uuid of the chosen file, or null when none is chosen. */
    value: string | null;
    onChange: (uuid: string | null) => void;
    accept?: string;
    error?: string | null;
    /** Shown when no file is chosen, for example the image used automatically. */
    placeholder?: { url: string | null; label: string } | null;
    /** Called with the chosen file's record once it loads, or null when it is not available. */
    onRecordLoad?: (record: MediaRecord | null) => void;
    /** Helper text under the field. */
    description?: string;
};

/** Form field that stores a media uuid and shows the chosen file. */
export function MediaPickerField({
    label,
    value,
    onChange,
    accept,
    error,
    placeholder,
    onRecordLoad,
    description,
}: Props) {
    const t = useTranslations();
    const [open, setOpen] = useState(false);
    const [preview, setPreview] = useState<{
        uuid: string;
        record: MediaRecord | null;
    } | null>(null);

    const reportRecord = useEffectEvent((record: MediaRecord | null) =>
        onRecordLoad?.(record),
    );

    useEffect(() => {
        if (!value) {
            return;
        }

        let active = true;

        mediaApi
            .showFile(value)
            .then((record) => {
                if (active) {
                    setPreview({ uuid: value, record });
                    reportRecord(record);
                }
            })
            .catch(() => {
                if (active) {
                    setPreview({ uuid: value, record: null });
                    reportRecord(null);
                }
            });

        return () => {
            active = false;
        };
    }, [value]);

    const shown = value && preview?.uuid === value ? preview.record : null;
    const previewUrl = !value
        ? (placeholder?.url ?? null)
        : shown?.category === 'pictures'
          ? (shown.thumbnail_url ?? shown.url)
          : null;
    const status = !value
        ? (placeholder?.label ?? t('media.no_file_selected'))
        : shown
          ? shown.name
          : preview?.uuid === value
            ? t('media.file_unavailable')
            : t('common.loading');

    return (
        <div className="flex flex-col gap-2">
            <FieldLabel>{label}</FieldLabel>
            <div className="flex flex-wrap items-center gap-4 rounded-xl border border-base-200 bg-background-100 p-3">
                <div className="flex size-20 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-background-soft-100 text-text-200">
                    {previewUrl ? (
                        <img
                            src={previewUrl}
                            alt=""
                            className="size-full object-cover"
                        />
                    ) : (
                        <FileImage className="size-8" />
                    )}
                </div>
                <p className="min-w-0 flex-1 basis-32 truncate text-sm text-text-100">
                    {status}
                </p>
                <div className="flex shrink-0 gap-2">
                    <Button
                        variant="primary"
                        appearance="outline"
                        onPress={() => setOpen(true)}
                    >
                        {t('media.browse')}
                    </Button>
                    {value && (
                        <Button variant="ghost" onPress={() => onChange(null)}>
                            {t('media.remove')}
                        </Button>
                    )}
                </div>
            </div>
            {description && <FieldDescription>{description}</FieldDescription>}
            {/* React Aria's FieldError renders only inside an invalid Aria field, and this field is a plain div. */}
            {error && (
                <p className="text-sm font-normal text-input-error">{error}</p>
            )}

            <MediaLibraryPicker
                open={open}
                onClose={() => setOpen(false)}
                onSelect={onChange}
                accept={accept}
            />
        </div>
    );
}
