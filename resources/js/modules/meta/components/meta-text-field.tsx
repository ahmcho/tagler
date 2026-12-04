import { Badge } from '@/components/tailgrids/core/badge';
import { Button } from '@/components/tailgrids/core/button';
import {
    FieldDescription,
    FieldError,
    FieldLabel,
} from '@/components/tailgrids/core/field';
import { Input } from '@/components/tailgrids/core/input';
import { TextField } from '@/components/tailgrids/core/text-field';
import { cn } from '@/utils/cn';
import type { SeoMetaStrings } from '../types';

type Props = {
    label: string;
    /** The custom value, or null when the field is automatic. */
    value: string | null;
    /** What visitors get while the field is automatic. */
    automatic: string;
    onChange: (value: string | null) => void;
    strings: SeoMetaStrings;
    /** The length search engines show. Past it the counter turns to a warning. Never a validation error. */
    hintLength?: number;
    maxLength: number;
    error?: string;
};

/**
 * A text field that shows its automatic value until the user edits it. An edit makes it custom, and a button
 * resets it to automatic (null).
 */
export function MetaTextField({
    label,
    value,
    automatic,
    onChange,
    strings,
    hintLength,
    maxLength,
    error,
}: Props) {
    const isAutomatic = value === null;
    const shown = value ?? automatic;
    const length = Array.from(shown).length;
    const isLong = hintLength !== undefined && length > hintLength;

    return (
        <TextField
            value={shown}
            onChange={onChange}
            invalid={Boolean(error)}
            className="flex w-full flex-col gap-1.5"
        >
            <div className="flex min-h-8 flex-wrap items-center justify-between gap-2">
                <FieldLabel>{label}</FieldLabel>
                {isAutomatic ? (
                    <Badge color="gray">{strings.automatic}</Badge>
                ) : (
                    <Button variant="ghost" onPress={() => onChange(null)}>
                        {strings.reset}
                    </Button>
                )}
            </div>
            <Input className="w-full" maxLength={maxLength} />
            {hintLength !== undefined && (
                <FieldDescription
                    className={cn(isLong && 'text-badge-warning-text')}
                >
                    {(isLong ? strings.counter_long : strings.counter)
                        .replace(':count', String(length))
                        .replace(':hint', String(hintLength))}
                </FieldDescription>
            )}
            <FieldError>{error}</FieldError>
        </TextField>
    );
}
