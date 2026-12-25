import { HttpResponseError } from '@inertiajs/core';
import { router, useHttp, usePage } from '@inertiajs/react';
import { useEcho } from '@laravel/echo-react';
import { useCallback, useEffect, useState } from 'react';
import { analyze, cancel, start, state, test } from '@/routes/posts/import';
import { drop } from '@/routes/posts/import/dump';
import {
    BlogImportDriverEnum,
    BlogImportErrorEnum,
    BlogImportKindEnum,
    BlogImportSourceEnum,
    BlogImportStatusEnum,
} from '@/types/generated';
import type {
    BlogImportPluginEnum,
    BlogImportStepEnum,
} from '@/types/generated';

export type BlogImportSettings = {
    source: BlogImportSourceEnum;
    driver: BlogImportDriverEnum;
    host: string;
    port: string;
    database: string;
    username: string;
    password: string;
    prefix: string;
    site_url: string;
    confirmed: boolean;
};

export type BlogImportSkipped = {
    type: 'post' | 'category' | 'tag';
    id: string;
    reason: string;
};

export type BlogAnalysis = {
    posts: number;
    published: number;
    scheduled: number;
    draft: number;
    categories: number;
    tags: number;
    images: number;
    authors: number;
    matched_authors: number;
    plugin: BlogImportPluginEnum;
    languages: string[];
    skipped_languages: string[];
    copied_locales: string[];
    skipped_count: number;
    skipped: BlogImportSkipped[];
    deletes: Record<'posts' | 'categories' | 'tags' | 'series', number>;
};

export type BlogImportResult = {
    posts: number;
    categories: number;
    tags: number;
    images: number;
    missing_images: number;
    skipped_count: number;
    /** The loaded dump that the import used. Null for another database. */
    dump_id: number | null;
};

type RunBase = {
    id: string;
    source: BlogImportSourceEnum;
    status: BlogImportStatusEnum;
    step: BlogImportStepEnum;
    current: number;
    total: number;
    error: BlogImportErrorEnum | null;
};

export type BlogImportRun = RunBase &
    (
        | { kind: BlogImportKindEnum.Dump; summary: null }
        | { kind: BlogImportKindEnum.Analysis; summary: BlogAnalysis | null }
        | { kind: BlogImportKindEnum.Import; summary: BlogImportResult | null }
    );

/** `request` is a failure without an answer from the import, for example no network. */
export type BlogImportError = BlogImportErrorEnum | 'request';

type RunResponse = { run: BlogImportRun | null };

/** Events can get lost, so the state is also read this often while a run works. */
const POLL_MS = 5000;

export const isRunning = (run: BlogImportRun | null): boolean =>
    run?.status === BlogImportStatusEnum.Running;

export const errorOf = (error: unknown): BlogImportError =>
    error instanceof HttpResponseError && error.response.status === 409
        ? BlogImportErrorEnum.Busy
        : 'request';

/** The default prefix of a new WordPress site. OctoberCMS has none. */
export const defaultPrefix = (source: BlogImportSourceEnum): string =>
    source === BlogImportSourceEnum.WordPress ? 'wp_' : '';

/**
 * The requests of the import dialog and the current run. The run comes from Reverb events and from the state route.
 *
 * `watchedRunId` is a run that the user started before and has not seen the end of.
 */
export function useBlogImport(watchedRunId: string | null) {
    const userId = usePage().props.auth.user.id;
    const form = useHttp<BlogImportSettings>({
        source: BlogImportSourceEnum.WordPress,
        driver: BlogImportDriverEnum.MySql,
        host: '',
        port: '',
        database: '',
        username: '',
        password: '',
        prefix: defaultPrefix(BlogImportSourceEnum.WordPress),
        site_url: '',
        confirmed: false,
    });
    const { submit } = useHttp();
    const [run, setRun] = useState<BlogImportRun | null>(null);
    const [isLoaded, setIsLoaded] = useState(false);

    /** A late answer must not bring a finished run back to "running". */
    const receive = useCallback((next: BlogImportRun | null) => {
        setRun((current) =>
            next === null || (current?.id === next.id && !isRunning(current))
                ? current
                : next,
        );
    }, []);

    const fetchRun = useCallback(async () => {
        const response = (await submit(state())) as RunResponse;

        return response.run;
        // `submit` is a new function on each render.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    useEcho<{ state: BlogImportRun }>(
        `blog-import.${userId}`,
        '.progressed',
        (event) => receive(event.state),
        [receive],
    );

    // Continue a run that works, or show the end of one that the user started before.
    useEffect(() => {
        fetchRun()
            .then((last) => {
                if (last && (isRunning(last) || last.id === watchedRunId)) {
                    form.setData((data) => ({
                        ...data,
                        source: last.source,
                        prefix: defaultPrefix(last.source),
                    }));
                    receive(last);
                }
            })
            .catch(() => undefined)
            .finally(() => setIsLoaded(true));
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    const running = isRunning(run);

    useEffect(() => {
        if (!running) {
            return;
        }

        const timer = setInterval(
            () =>
                void fetchRun()
                    .then(receive)
                    .catch(() => undefined),
            POLL_MS,
        );

        return () => clearInterval(timer);
    }, [running, fetchRun, receive]);

    const isImported =
        run?.kind === BlogImportKindEnum.Import &&
        run.status === BlogImportStatusEnum.Completed;

    useEffect(() => {
        if (isImported) {
            router.reload();
        }
    }, [isImported]);

    /** `true` when the run started, else the error. Null means that the fields show it. */
    const startRun = async (
        kind: BlogImportKindEnum,
    ): Promise<true | BlogImportError | null> => {
        const route = kind === BlogImportKindEnum.Import ? start : analyze;

        try {
            // A validation error does not throw. It gives no response.
            const response = (await form.post(route.url())) as
                | RunResponse
                | undefined;

            if (!response) {
                return null;
            }

            setRun(response.run);

            return true;
        } catch (error) {
            return errorOf(error);
        }
    };

    const testConnection = async (): Promise<true | BlogImportError | null> => {
        try {
            const response = (await form.post(test.url())) as
                | { error: BlogImportErrorEnum | null }
                | undefined;

            return response ? (response.error ?? true) : null;
        } catch (error) {
            return errorOf(error);
        }
    };

    const cancelRun = async (): Promise<boolean> => {
        try {
            receive(((await submit(cancel())) as RunResponse).run);

            return true;
        } catch {
            return false;
        }
    };

    /** Deletes the loaded dump that the last import used. Null when it is gone. */
    const dropDump = async (): Promise<BlogImportError | null> => {
        try {
            const response = (await submit(drop())) as {
                error: BlogImportErrorEnum | null;
            };

            return response.error;
        } catch (error) {
            return errorOf(error);
        }
    };

    return {
        form,
        run,
        setRun,
        isLoaded,
        startRun,
        testConnection,
        cancelRun,
        dropDump,
    };
}
