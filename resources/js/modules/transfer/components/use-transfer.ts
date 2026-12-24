import { HttpResponseError } from '@inertiajs/core';
import { useHttp } from '@inertiajs/react';
import { useEcho } from '@laravel/echo-react';
import { useCallback, useEffect, useState } from 'react';
import { exportMethod, importMethod, inspect, state } from '@/routes/transfer';
import { TransferErrorEnum } from '@/types/generated';
import type {
    TransferKindEnum,
    TransferStatusEnum,
    TransferStepEnum,
    TransferTableEnum,
} from '@/types/generated';

type TransferCounts = {
    tables: Record<TransferTableEnum, number>;
    files: number;
    missing_files: number;
};

export type TransferManifest = TransferCounts & {
    app_name: string;
    source_url: string;
    created_at: string;
};

export type TransferRun = {
    id: string;
    kind: TransferKindEnum;
    status: TransferStatusEnum;
    /** Null while the run waits for the queue. */
    step: TransferStepEnum | null;
    current: number;
    total: number;
    summary: TransferCounts | null;
    error: TransferErrorEnum | null;
    /** The address of this page after an import, which can change the backend path. */
    url: string | null;
    is_active: boolean;
};

/** `request` is a failure without an answer from the module, for example no network. */
export type TransferError = TransferErrorEnum | 'request';

type RunResponse = { run: TransferRun | null };

/** Events can get lost, so the state is also read this often while a run works. */
const POLL_MS = 3000;

const statusOf = (error: unknown): number | null =>
    error instanceof HttpResponseError ? error.response.status : null;

/**
 * The requests of the page and the newest run. The run comes from Reverb events and from the state route.
 *
 * `onFinish` gets a run that ended while the page was open.
 */
export function useTransfer(
    initialRun: TransferRun | null,
    onFinish: (run: TransferRun) => void,
) {
    const http = useHttp<{ upload_id: string; confirmed: boolean }>({
        upload_id: '',
        confirmed: false,
    });
    const { submit } = useHttp();
    const [run, setRun] = useState(initialRun);
    const [isStarting, setIsStarting] = useState(false);
    const isActive = run?.is_active ?? false;

    /** A late answer must not bring a finished run back to work. */
    const receive = useCallback((next: TransferRun | null) => {
        setRun((current) =>
            next === null || (current?.id === next.id && !current.is_active)
                ? current
                : next,
        );
    }, []);

    useEcho<{ run: TransferRun }>(
        'transfer',
        '.progressed',
        (event) => receive(event.run),
        [receive],
    );

    const nextUrl = run?.url ?? null;

    useEffect(() => {
        if (!isActive) {
            return;
        }

        const timer = setInterval(() => {
            (submit(state()) as Promise<RunResponse>)
                .then((response) => receive(response.run))
                .catch((error: unknown) => {
                    // The import moved the panel to another address before it ended.
                    if (statusOf(error) === 404 && nextUrl) {
                        window.location.assign(nextUrl);
                    }
                });
        }, POLL_MS);

        return () => clearInterval(timer);
        // `submit` is a new function on each render.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [isActive, nextUrl, receive]);

    // The run that this page saw at work.
    const [watchedId, setWatchedId] = useState<string | null>(null);

    if (run && isActive && watchedId !== run.id) {
        setWatchedId(run.id);
    }

    useEffect(() => {
        if (run && !isActive && watchedId === run.id) {
            onFinish(run);
        }
        // Only the end of the run counts, not a new callback.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [isActive, run?.id]);

    const post = async (
        url: string,
        data: { upload_id: string; confirmed: boolean },
    ): Promise<unknown> => {
        http.transform(() => data);

        return http.post(url);
    };

    /** Null when the run started. */
    const start = async (uploadId?: string): Promise<TransferError | null> => {
        setIsStarting(true);

        try {
            const response = (await post(
                uploadId === undefined
                    ? exportMethod.url()
                    : importMethod.url(),
                { upload_id: uploadId ?? '', confirmed: true },
            )) as RunResponse | undefined;

            if (!response?.run) {
                return 'request';
            }

            setRun(response.run);

            return null;
        } catch (error) {
            return statusOf(error) === 409 ? TransferErrorEnum.Busy : 'request';
        } finally {
            setIsStarting(false);
        }
    };

    const inspectUpload = async (
        uploadId: string,
    ): Promise<TransferManifest | TransferError> => {
        try {
            const response = (await post(inspect.url(), {
                upload_id: uploadId,
                confirmed: false,
            })) as
                | {
                      manifest: TransferManifest | null;
                      error: TransferErrorEnum | null;
                  }
                | undefined;

            return response?.manifest ?? response?.error ?? 'request';
        } catch {
            return 'request';
        }
    };

    return { run, isActive, isStarting, start, inspectUpload };
}
