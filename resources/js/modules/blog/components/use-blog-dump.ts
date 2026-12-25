import { useHttp } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { errorOf, isRunning } from '@/modules/blog/components/use-blog-import';
import type {
    BlogImportError,
    BlogImportRun,
} from '@/modules/blog/components/use-blog-import';
import { load, show, upload } from '@/routes/posts/import/dump';
import { BlogImportErrorEnum, BlogImportKindEnum } from '@/types/generated';
import type {
    BlogImportDriverEnum,
    BlogImportSourceEnum,
} from '@/types/generated';
import { uploadInChunks } from '@/utils/upload-in-chunks';

/** A dump on the import server, with the login that can only read it. */
export type BlogDump = {
    id: number;
    file_name: string;
    loaded_at: string;
    driver: BlogImportDriverEnum;
    host: string;
    port: string;
    database: string;
    username: string;
    password: string;
    prefix: string;
};

export type BlogDumpInfo = {
    dump: BlogDump | null;
    /** Why dumps cannot be loaded. */
    error: BlogImportErrorEnum | null;
    max_bytes: number;
};

/**
 * The dump step: the loaded dump of the chosen system, the upload of a new one and the start of its load.
 *
 * `onDump` gets the loaded dump each time it is read.
 */
export function useBlogDump(
    source: BlogImportSourceEnum,
    run: BlogImportRun | null,
    onRun: (run: BlogImportRun) => void,
    onDump: (dump: BlogDump) => void,
) {
    const { submit } = useHttp();
    const http = useHttp<Record<string, string>>({});
    const [info, setInfo] = useState<BlogDumpInfo | null>(null);
    const [error, setError] = useState<BlogImportError | null>(null);
    const [uploading, setUploading] = useState<{
        name: string;
        percent: number;
    } | null>(null);
    const abort = useRef<AbortController | null>(null);

    useEffect(() => () => abort.current?.abort(), []);

    const read = async () => {
        setInfo(null);
        setError(null);

        try {
            const next = (await submit(show(source))) as BlogDumpInfo;
            setInfo(next);

            if (next.dump) {
                onDump(next.dump);
            }
        } catch (failure) {
            setError(errorOf(failure));
        }
    };

    // The end of a load. A failed one keeps the dump that was there before.
    const finishedId =
        run?.kind === BlogImportKindEnum.Dump && !isRunning(run)
            ? run.id
            : null;

    useEffect(() => {
        if (finishedId) {
            // eslint-disable-next-line react-hooks/set-state-in-effect
            void read();
        }
        // Only the end of the run counts, not a new callback.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [finishedId]);

    const send = async (file: File) => {
        setError(null);

        if (info && file.size > info.max_bytes) {
            setError(BlogImportErrorEnum.DumpTooLarge);

            return;
        }

        const controller = new AbortController();
        abort.current = controller;
        const showPercent = (percent: number) =>
            setUploading({ name: file.name, percent });
        showPercent(0);

        try {
            const uploadId = await uploadInChunks({
                url: upload.url(),
                file,
                onProgress: showPercent,
                signal: controller.signal,
            });

            http.transform(() => ({
                source,
                upload_id: uploadId,
                file_name: file.name,
            }));
            const response = (await http.post(load.url())) as
                | {
                      run: BlogImportRun | null;
                      error: BlogImportErrorEnum | null;
                  }
                | undefined;

            if (response?.run) {
                onRun(response.run);
            } else {
                setError(response?.error ?? 'request');
            }
        } catch (failure) {
            if (!controller.signal.aborted) {
                setError(errorOf(failure));
            }
        } finally {
            setUploading(null);
        }
    };

    return {
        info,
        error,
        uploading,
        read,
        send,
        stopUpload: () => abort.current?.abort(),
    };
}
