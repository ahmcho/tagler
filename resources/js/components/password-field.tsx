import { Eye, EyeOff } from 'lucide-react';
import { useState } from 'react';
import type { Ref } from 'react';
import { Button } from '@/components/tailgrids/core/button';
import { FieldError, FieldLabel } from '@/components/tailgrids/core/field';
import { Input } from '@/components/tailgrids/core/input';
import type { TextFieldProps } from '@/components/tailgrids/core/text-field';
import { TextField } from '@/components/tailgrids/core/text-field';
import { useTranslations } from '@/hooks/use-translations';

type PasswordFieldProps = Omit<TextFieldProps, 'type' | 'children'> & {
    label: string;
    error?: string;
    placeholder?: string;
    autoComplete?: string;
    tabIndex?: number;
    inputRef?: Ref<HTMLInputElement>;
};

export function PasswordField({
    label,
    error,
    placeholder,
    autoComplete,
    tabIndex,
    inputRef,
    ...props
}: PasswordFieldProps) {
    const t = useTranslations();
    const [isVisible, setIsVisible] = useState(false);

    return (
        <TextField
            {...props}
            type={isVisible ? 'text' : 'password'}
            invalid={Boolean(error)}
            className="flex w-full flex-col gap-1.5"
        >
            <FieldLabel>{label}</FieldLabel>
            <div className="relative w-full">
                <Input
                    ref={inputRef}
                    placeholder={placeholder}
                    autoComplete={autoComplete}
                    tabIndex={tabIndex}
                    className="w-full pr-11"
                />
                <Button
                    variant="ghost"
                    iconOnly
                    size="xs"
                    aria-label={
                        isVisible
                            ? t('common.hide_password')
                            : t('common.show_password')
                    }
                    className="absolute inset-y-0 right-1 my-auto"
                    onPress={() => setIsVisible(!isVisible)}
                >
                    {isVisible ? <EyeOff /> : <Eye />}
                </Button>
            </div>
            <FieldError>{error}</FieldError>
        </TextField>
    );
}
