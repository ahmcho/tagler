import { Check, Copy, TriangleAlert, Upload } from 'lucide-react';
import { useRef, useState } from 'react';
import { ResourceConfirmDialog } from '@/components/resource/resource-confirm-dialog';
import { RunAlert } from '@/components/run-parts';
import { Button } from '@/components/tailgrids/core/button';
import { Checkbox } from '@/components/tailgrids/core/checkbox';
import { Progress } from '@/components/tailgrids/core/progress';
import { Spinner } from '@/components/tailgrids/core/spinner';
import { useClipboard } from '@/hooks/use-clipboard';
import { useTranslations } from '@/hooks/use-translations';
import type {
    BlogDump,
    useBlogDump,
} from '@/modules/blog/components/use-blog-dump';
import type { BlogImportError } from '@/modules/blog/components/use-blog-import';
import { formatBytes } from '@/modules/media/lib/format';

const DETAILS = [
    'host',
    'port',
    'database',
    'username',
    'password',
    'prefix',
] as const;

/** The connection data of a loaded dump. Each value has a copy button. */
function DumpDetails({ dump }: { dump: BlogDump }) {
    const t = useTranslations();
    const [, copy] = useClipboard();
    // The database and the user have the same name, so the value does not tell which one was copied.
    const [copied, setCopied] = useState<string | null>(null);

    return (
        <div className="space-y-2">
            <p className="break-words">
                {t('posts.import.dump.loaded', {
                    file: dump.file_name,
                    date: dump.loaded_at,
                })}
            </p>
            <dl className="divide-y divide-base-100">
                <div className="flex min-h-10 items-center justify-between gap-4 py-1">
                    <dt>{t('posts.import.driver')}</dt>
                    <dd className="font-medium text-title-50">
                        {t(`posts.import.driver_${dump.driver}`)}
                    </dd>
                </div>
                {DETAILS.map((name) => {
                    const label = t(`posts.import.${name}`);

                    return (
                        <div
                            key={name}
                            className="flex min-h-10 items-center justify-between gap-4 py-1"
                        >
                            <dt className="shrink-0">{label}</dt>
                            <dd className="flex min-w-0 items-center gap-1 font-mono text-title-50">
                                <span className="break-all">
                                    {dump[name] || '—'}
                                </span>
                                {dump[name] && (
                                    <Button
                                        variant="ghost"
                                        iconOnly
                                        aria-label={t(
                                            copied === name
                                                ? 'posts.import.dump.copied'
                                                : 'posts.import.dump.copy',
                                            { name: label },
                                        )}
                                        onPress={() =>
                                            void copy(dump[name]).then(
                                                (isCopied) =>
                                                    setCopied(
                                                        isCopied ? name : null,
                                                    ),
                                            )
                                        }
                                    >
                                        {copied === name ? (
                                            <Check className="text-success-500" />
                                        ) : (
                                            <Copy />
                                        )}
                                    </Button>
                                )}
                            </dd>
                        </div>
                    );
                })}
            </dl>
            <p>{t('posts.import.dump.details_help')}</p>
        </div>
    );
}

/** Shows the loaded dump and uploads a new one. A new dump replaces the loaded one after a confirmation. */
export function DumpPanel({
    state,
}: {
    state: ReturnType<typeof useBlogDump>;
}) {
    const t = useTranslations();
    const input = useRef<HTMLInputElement>(null);
    const [replacement, setReplacement] = useState<File | null>(null);
    const { info, error, uploading, send } = state;

    if (uploading) {
        return (
            <div className="space-y-2" aria-live="polite">
                <p className="break-all">
                    {t('posts.import.dump.uploading', { name: uploading.name })}
                </p>
                <Progress
                    progress={uploading.percent}
                    withLabel
                    className="max-w-none"
                />
            </div>
        );
    }

    return (
        <div className="space-y-4">
            {!info && !error && <Spinner className="size-5" />}
            {info?.dump && <DumpDetails dump={info.dump} />}
            {info?.error && (
                <RunAlert
                    status="warning"
                    title={t('posts.import.dump.unavailable')}
                >
                    {t(`posts.import.errors.${info.error}`)}
                </RunAlert>
            )}
            {error && (
                <RunAlert
                    status="error"
                    title={t(`posts.import.errors.${error}`)}
                />
            )}
            {info && !info.error && (
                <div className="space-y-2">
                    <input
                        ref={input}
                        type="file"
                        accept=".sql,.gz,.zip"
                        className="hidden"
                        aria-label={t('posts.import.dump.choose')}
                        onChange={(event) => {
                            const file = event.target.files?.[0];
                            event.target.value = '';

                            if (file && info.dump) {
                                setReplacement(file);
                            } else if (file) {
                                void send(file);
                            }
                        }}
                    />
                    <Button
                        appearance="outline"
                        onPress={() => input.current?.click()}
                    >
                        <Upload />
                        {t(
                            info.dump
                                ? 'posts.import.dump.choose_other'
                                : 'posts.import.dump.choose',
                        )}
                    </Button>
                    <p className="text-sm text-text-100">
                        {t('posts.import.dump.hint', {
                            size: formatBytes(info.max_bytes),
                        })}
                    </p>
                </div>
            )}
            <ResourceConfirmDialog
                pending={
                    replacement
                        ? {
                              title: t('posts.import.dump.replace_title'),
                              description: t(
                                  'posts.import.dump.replace_description',
                                  { file: info?.dump?.file_name ?? '' },
                              ),
                              confirmLabel: t('posts.import.dump.replace'),
                              icon: <TriangleAlert />,
                              tone: 'danger',
                              run: () => undefined,
                          }
                        : null
                }
                onClose={() => setReplacement(null)}
                onConfirm={() => {
                    setReplacement(null);

                    if (replacement) {
                        void send(replacement);
                    }
                }}
            />
        </div>
    );
}

/** Asks before it drops the database that the import used. Nothing happens until the user confirms. */
export function DropDump({
    onDrop,
}: {
    onDrop: () => Promise<BlogImportError | null>;
}) {
    const t = useTranslations();
    const [status, setStatus] = useState<
        'open' | 'confirming' | 'dropping' | 'dropped'
    >('open');
    const [error, setError] = useState<BlogImportError | null>(null);

    if (status === 'dropped') {
        return (
            <RunAlert status="success" title={t('posts.import.dump.dropped')} />
        );
    }

    const confirm = async () => {
        setStatus('dropping');
        const failure = await onDrop();
        setError(failure);
        setStatus(failure ? 'open' : 'dropped');
    };

    return (
        <div className="space-y-2">
            <label className="flex cursor-pointer items-center gap-3 text-text-50">
                <Checkbox
                    checked={status !== 'open'}
                    disabled={status === 'dropping'}
                    onChange={() => {
                        setError(null);
                        setStatus('confirming');
                    }}
                />
                {t('posts.import.dump.drop')}
            </label>
            {error && (
                <p role="alert" className="text-error-500">
                    {t(`posts.import.errors.${error}`)}
                </p>
            )}
            <ResourceConfirmDialog
                pending={
                    status === 'confirming'
                        ? {
                              title: t('posts.import.dump.drop_title'),
                              description: t(
                                  'posts.import.dump.drop_description',
                              ),
                              confirmLabel: t('posts.import.dump.drop_confirm'),
                              icon: <TriangleAlert />,
                              tone: 'danger',
                              run: () => undefined,
                          }
                        : null
                }
                onClose={() => setStatus('open')}
                onConfirm={() => void confirm()}
            />
        </div>
    );
}
