import { csrfToken } from '@/utils/csrf-token';

type Options = {
    /** A route whose request extends `ChunkUploadRequest`. */
    url: string;
    file: File;
    /** The uploaded part, from 0 to 100. */
    onProgress?: (percent: number) => void;
    signal?: AbortSignal;
    /** Not more than `modules.media.chunked_upload.chunk_kilobytes`. */
    chunkBytes?: number;
};

const ATTEMPTS = 3;
const RETRY_MS = 1000;

export class ChunkUploadError extends Error {
    constructor(public readonly status: number) {
        super(`The upload failed with status ${status}.`);
    }
}

/**
 * Sends a file in small requests, one after another, and returns the id of the upload. Any feature can use it: give
 * the id to the server to use the finished file. A failed chunk is sent again, so a short network problem does not
 * stop a large upload.
 */
export async function uploadInChunks({
    url,
    file,
    onProgress,
    signal,
    chunkBytes = 5 * 1024 * 1024,
}: Options): Promise<string> {
    const uploadId = createId();
    let offset = 0;
    let failures = 0;

    while (offset < file.size) {
        const body = new FormData();
        body.set('upload_id', uploadId);
        body.set('offset', String(offset));
        body.set('chunk', file.slice(offset, offset + chunkBytes), 'chunk');

        const response = await fetch(url, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-XSRF-TOKEN': csrfToken(),
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
            body,
            signal,
        }).catch((error: unknown) => {
            if (signal?.aborted) {
                throw error;
            }

            return null;
        });

        // 409: the server has another size, for example when the answer to the last chunk was lost.
        if (response?.ok || response?.status === 409) {
            const { received } = (await response.json()) as {
                received: number;
            };

            failures = received > offset ? 0 : failures + 1;
            offset = received;
            onProgress?.(Math.round((offset / file.size) * 100));
        } else {
            const isTemporary = !response || response.status >= 500;
            failures = isTemporary ? failures + 1 : ATTEMPTS;
        }

        if (failures >= ATTEMPTS) {
            throw new ChunkUploadError(response?.status ?? 0);
        }

        if (failures > 0) {
            await new Promise((resolve) =>
                setTimeout(resolve, RETRY_MS * failures),
            );
        }
    }

    return uploadId;
}

/** `crypto.randomUUID` exists only on HTTPS and localhost. */
function createId(): string {
    const bytes = crypto.getRandomValues(new Uint8Array(16));
    bytes[6] = (bytes[6] & 0x0f) | 0x40;
    bytes[8] = (bytes[8] & 0x3f) | 0x80;
    const hex = Array.from(bytes, (byte) => byte.toString(16).padStart(2, '0'));

    return [
        hex.slice(0, 4),
        hex.slice(4, 6),
        hex.slice(6, 8),
        hex.slice(8, 10),
        hex.slice(10),
    ]
        .map((part) => part.join(''))
        .join('-');
}
