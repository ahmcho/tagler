import { afterEach, expect, test, vi } from 'vitest';
import { ChunkUploadError, uploadInChunks } from './upload-in-chunks';

const file = new File(['abcdefghij'], 'site.zip');

const answer = (status: number, received = 0) =>
    new Response(JSON.stringify({ received }), { status });

const upload = (
    fetchMock: ReturnType<typeof vi.fn>,
    percents: number[] = [],
) => {
    vi.stubGlobal('fetch', fetchMock);
    vi.stubGlobal('document', { cookie: 'XSRF-TOKEN=token' });

    return uploadInChunks({
        url: '/upload',
        file,
        chunkBytes: 4,
        onProgress: (percent) => percents.push(percent),
    });
};

const offsets = (fetchMock: ReturnType<typeof vi.fn>) =>
    fetchMock.mock.calls.map(([, init]) => init.body.get('offset'));

afterEach(() => {
    vi.unstubAllGlobals();
    vi.useRealTimers();
});

test('sends the chunks in order under one id', async () => {
    const percents: number[] = [];
    const fetchMock = vi
        .fn()
        .mockResolvedValueOnce(answer(200, 4))
        .mockResolvedValueOnce(answer(200, 8))
        .mockResolvedValueOnce(answer(200, 10));

    const id = await upload(fetchMock, percents);

    expect(id).toMatch(
        /^[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}$/,
    );
    expect(offsets(fetchMock)).toEqual(['0', '4', '8']);
    expect(fetchMock.mock.calls[2][1].body.get('chunk').size).toBe(2);
    expect(percents).toEqual([40, 80, 100]);
});

test('sends a failed chunk again and continues at the size of the server', async () => {
    vi.useFakeTimers();
    const fetchMock = vi
        .fn()
        .mockRejectedValueOnce(new TypeError('network'))
        .mockResolvedValueOnce(answer(409, 4))
        .mockResolvedValueOnce(answer(200, 8))
        .mockResolvedValueOnce(answer(200, 10));

    const result = upload(fetchMock);
    await vi.runAllTimersAsync();
    await result;

    expect(offsets(fetchMock)).toEqual(['0', '0', '4', '8']);
});

test('stops at once when the server refuses the chunk', async () => {
    const fetchMock = vi.fn().mockResolvedValue(answer(422));

    await expect(upload(fetchMock)).rejects.toEqual(new ChunkUploadError(422));
    expect(fetchMock).toHaveBeenCalledTimes(1);
});
