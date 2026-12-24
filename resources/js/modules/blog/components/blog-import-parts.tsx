import { PasswordField } from '@/components/password-field';
import { RunSteps, SummaryList } from '@/components/run-parts';
import type { RunStepsStatus } from '@/components/run-parts';
import { SelectField } from '@/components/select-field';
import {
    FieldDescription,
    FieldError,
    FieldLabel,
} from '@/components/tailgrids/core/field';
import { Input } from '@/components/tailgrids/core/input';
import { TextField } from '@/components/tailgrids/core/text-field';
import { useTranslations } from '@/hooks/use-translations';
import type {
    BlogAnalysis,
    BlogImportRun,
    BlogImportSettings,
} from '@/modules/blog/components/use-blog-import';
import {
    BlogImportDriverEnum,
    BlogImportKindEnum,
    BlogImportPluginEnum,
    BlogImportSourceEnum,
    BlogImportStatusEnum,
    BlogImportStepEnum,
} from '@/types/generated';

type SettingsProps = {
    data: BlogImportSettings;
    errors: Partial<Record<keyof BlogImportSettings, string>>;
    onChange: (changes: Partial<BlogImportSettings>) => void;
};

export function SourceChoice({
    data,
    onChange,
}: Omit<SettingsProps, 'errors'>) {
    const t = useTranslations();

    return (
        <fieldset className="space-y-3">
            <legend className="sr-only">{t('posts.import.source')}</legend>
            {Object.values(BlogImportSourceEnum).map((source) => (
                <label
                    key={source}
                    className="flex cursor-pointer items-center gap-3 rounded-lg border border-base-200 px-4 py-3 text-sm font-medium text-title-50 has-checked:border-primary-500 has-focus-visible:ring-4 has-focus-visible:ring-primary-500/20"
                >
                    <input
                        type="radio"
                        name="source"
                        value={source}
                        checked={data.source === source}
                        onChange={() =>
                            onChange({
                                source,
                                // The default prefix of a new WordPress site. OctoberCMS has none.
                                prefix:
                                    source === BlogImportSourceEnum.WordPress
                                        ? 'wp_'
                                        : '',
                            })
                        }
                        className="size-4 accent-primary-500 outline-none"
                    />
                    {t(`posts.import.source_${source}`)}
                </label>
            ))}
        </fieldset>
    );
}

export function ConnectionFields({ data, errors, onChange }: SettingsProps) {
    const t = useTranslations();
    const isSqlite = data.driver === BlogImportDriverEnum.Sqlite;

    const field = (
        name: 'host' | 'port' | 'database' | 'username' | 'prefix' | 'site_url',
        options: {
            label?: string;
            help?: string;
            placeholder?: string;
            wide?: boolean;
        } = {},
    ) => (
        <TextField
            value={data[name]}
            onChange={(value) => onChange({ [name]: value })}
            invalid={Boolean(errors[name])}
            className={`flex w-full flex-col gap-1.5 ${options.wide ? 'sm:col-span-2' : ''}`}
        >
            <FieldLabel>
                {options.label ?? t(`posts.import.${name}`)}
            </FieldLabel>
            <Input
                placeholder={options.placeholder}
                autoComplete="off"
                className="w-full"
            />
            {options.help && (
                <FieldDescription>{options.help}</FieldDescription>
            )}
            <FieldError>{errors[name]}</FieldError>
        </TextField>
    );

    return (
        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div className="sm:col-span-2">
                <SelectField
                    label={t('posts.import.driver')}
                    value={data.driver}
                    onChange={(value) =>
                        onChange({ driver: value as BlogImportDriverEnum })
                    }
                    options={Object.values(BlogImportDriverEnum).map(
                        (driver) => ({
                            value: driver,
                            label: t(`posts.import.driver_${driver}`),
                        }),
                    )}
                />
            </div>
            {isSqlite ? (
                field('database', {
                    label: t('posts.import.file'),
                    help: t('posts.import.file_help'),
                    placeholder: 'old-site.sqlite',
                    wide: true,
                })
            ) : (
                <>
                    {field('host', {
                        help: t('posts.import.host_help'),
                        placeholder: 'host.docker.internal',
                        wide: true,
                    })}
                    {field('port', {
                        placeholder:
                            data.driver === BlogImportDriverEnum.PostgreSql
                                ? '5432'
                                : '3306',
                    })}
                    {field('database')}
                    {field('username')}
                    <PasswordField
                        label={t('posts.import.password')}
                        value={data.password}
                        onChange={(password) => onChange({ password })}
                        error={errors.password}
                        autoComplete="new-password"
                    />
                </>
            )}
            {field('prefix', { wide: isSqlite })}
            {field('site_url', {
                help: t('posts.import.site_url_help'),
                placeholder: 'https://old-site.example',
                wide: true,
            })}
        </div>
    );
}

const ANALYSIS_STEPS = [
    BlogImportStepEnum.Connecting,
    BlogImportStepEnum.Reading,
    BlogImportStepEnum.Checking,
];

const IMPORT_STEPS = [
    ...ANALYSIS_STEPS,
    BlogImportStepEnum.Images,
    BlogImportStepEnum.Deleting,
    BlogImportStepEnum.Saving,
];

/** The live steps of the import. A cancelled run stops at its step, as a failed one does. */
export function ImportSteps({ run }: { run: BlogImportRun }) {
    const t = useTranslations();
    const steps =
        run.kind === BlogImportKindEnum.Import ? IMPORT_STEPS : ANALYSIS_STEPS;

    return (
        <RunSteps
            steps={steps.map((step) => ({
                value: step,
                label: t(`posts.import.steps.${step}`),
            }))}
            active={run.step}
            status={
                {
                    [BlogImportStatusEnum.Running]: 'active',
                    [BlogImportStatusEnum.Completed]: 'done',
                    [BlogImportStatusEnum.Cancelled]: 'stopped',
                    [BlogImportStatusEnum.Failed]: 'stopped',
                }[run.status] as RunStepsStatus
            }
            current={run.current}
            total={run.total}
            countLabel={t('posts.import.progress', {
                current: run.current,
                total: run.total,
            })}
        />
    );
}

const codes = (languages: string[]) =>
    languages.map((code) => code.toUpperCase()).join(', ');

export function AnalysisSummary({ analysis }: { analysis: BlogAnalysis }) {
    const t = useTranslations();

    return (
        <div className="space-y-4">
            <SummaryList
                rows={[
                    {
                        label: t('posts.import.posts'),
                        value: analysis.posts,
                        detail: t('posts.import.posts_detail', {
                            published: analysis.published,
                            scheduled: analysis.scheduled,
                            draft: analysis.draft,
                        }),
                    },
                    {
                        label: t('posts.import.categories'),
                        value: analysis.categories,
                    },
                    { label: t('posts.import.tags'), value: analysis.tags },
                    { label: t('posts.import.images'), value: analysis.images },
                    {
                        label: t('posts.import.authors'),
                        value: analysis.authors,
                        detail: t('posts.import.authors_detail', {
                            matched: analysis.matched_authors,
                            total: analysis.authors,
                        }),
                    },
                    {
                        label: t('posts.import.plugin'),
                        value: t(`posts.import.plugins.${analysis.plugin}`),
                    },
                    ...(analysis.plugin === BlogImportPluginEnum.None
                        ? []
                        : [
                              {
                                  label: t('posts.import.languages'),
                                  value: codes(analysis.languages),
                              },
                          ]),
                ]}
            />
            {analysis.skipped_languages.length > 0 && (
                <p>
                    {t('posts.import.skipped_languages', {
                        languages: codes(analysis.skipped_languages),
                    })}
                </p>
            )}
            {analysis.copied_locales.length > 0 && (
                <p>
                    {t('posts.import.copied_locales', {
                        languages: codes(analysis.copied_locales),
                    })}
                </p>
            )}
            {analysis.skipped_count > 0 && (
                <details>
                    <summary className="cursor-pointer font-medium text-title-50">
                        {t('posts.import.skipped', {
                            count: analysis.skipped_count,
                        })}
                    </summary>
                    <ul className="mt-2 space-y-1">
                        {analysis.skipped.map(({ type, id, reason }) => (
                            <li key={`${type}-${id}`}>
                                {t('posts.import.skipped_item', {
                                    type: t(`posts.import.types.${type}`),
                                    id,
                                    reason: t(`posts.import.reasons.${reason}`),
                                })}
                            </li>
                        ))}
                        {analysis.skipped_count > analysis.skipped.length && (
                            <li>…</li>
                        )}
                    </ul>
                </details>
            )}
        </div>
    );
}
