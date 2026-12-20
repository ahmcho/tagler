import { CodeEditor } from '@/components/code-editor';
import { FieldLabel } from '@/components/tailgrids/core/field';
import { ErrorMessage } from '@/modules/pages/components/content-form-fields';

/** The code section editor of a page or post, built by the server with translated labels. */
export type CodeSectionField = {
    label: string;
    help: string;
};

type Props = {
    field: CodeSectionField;
    value: string;
    onChange: (code: string) => void;
    error?: string;
};

/** The PHP code section of a page or post form. */
export function CodeSectionInput({ field, value, onChange, error }: Props) {
    return (
        <div className="flex flex-col gap-3">
            <FieldLabel>{field.label}</FieldLabel>
            <p className="text-sm text-title-50">{field.help}</p>
            <CodeEditor
                value={value}
                onChange={onChange}
                mode="php"
                label={field.label}
                hasError={Boolean(error)}
            />
            <ErrorMessage message={error} />
        </div>
    );
}
