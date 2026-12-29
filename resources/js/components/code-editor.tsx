import { css } from '@codemirror/lang-css';
import { html } from '@codemirror/lang-html';
import { javascript } from '@codemirror/lang-javascript';
import { php } from '@codemirror/lang-php';
import { StreamLanguage } from '@codemirror/language';
import { jinja2 } from '@codemirror/legacy-modes/mode/jinja2';
import { basicSetup, EditorView } from 'codemirror';
import { useEffect, useRef } from 'react';

export type CodeEditorMode = 'twig' | 'html' | 'css' | 'js' | 'php';

/** Twig has no CodeMirror mode; jinja2 has the same tag, filter and expression syntax. */
const languages = {
    twig: () => StreamLanguage.define(jinja2),
    html: () => html(),
    css: () => css(),
    js: () => javascript(),
    /** Plain PHP: a page's code section has no HTML around it. */
    php: () => php({ plain: true }),
};

const editorTheme = EditorView.theme({
    '&': { fontSize: '13px', minHeight: '24rem' },
    '.cm-scroller': { fontFamily: 'ui-monospace, monospace' },
});

type CodeEditorProps = {
    value: string;
    onChange: (value: string) => void;
    mode: CodeEditorMode;
    label: string;
    hasError?: boolean;
};

/**
 * A CodeMirror 6 editor. The editor keeps its own document: `value` is read when it mounts, so give the component
 * a new `key` to load a different text.
 */
export function CodeEditor({
    value,
    onChange,
    mode,
    label,
    hasError = false,
}: CodeEditorProps) {
    const parent = useRef<HTMLDivElement>(null);
    const latestOnChange = useRef(onChange);

    useEffect(() => {
        latestOnChange.current = onChange;
    }, [onChange]);

    useEffect(() => {
        const view = new EditorView({
            doc: value,
            parent: parent.current!,
            extensions: [
                basicSetup,
                languages[mode](),
                editorTheme,
                EditorView.contentAttributes.of({ 'aria-label': label }),
                EditorView.updateListener.of((update) => {
                    if (update.docChanged) {
                        latestOnChange.current(update.state.doc.toString());
                    }
                }),
            ],
        });

        return () => view.destroy();
        // The document is read once; a new `key` remounts the editor.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [mode, label]);

    return (
        <div
            ref={parent}
            className={`overflow-hidden rounded-lg border bg-white text-left dark:bg-white ${hasError ? 'border-input-error' : 'border-base-300'}`}
        />
    );
}
