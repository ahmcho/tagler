// @vitest-environment happy-dom
import { cleanup, render, screen } from '@testing-library/react';
import { StrictMode } from 'react';
import { afterEach, beforeEach, expect, it, vi } from 'vitest';
import type { TransferRun } from '@/modules/transfer/components/use-transfer';
import { TransferKindEnum, TransferStatusEnum } from '@/types/generated';
import ImportExport from './import-export';

const showToast = vi.hoisted(() => vi.fn());

vi.mock('@/components/flash-toaster', () => ({ showToast }));
vi.mock('@/hooks/use-ability', () => ({ useAbility: () => () => true }));
vi.mock('@/hooks/use-translations', () => ({
    useTranslations: () => (key: string) => key,
}));
vi.mock('@inertiajs/react', () => ({
    Head: () => null,
    router: { reload: vi.fn() },
    useHttp: () => ({}),
}));
vi.mock('@laravel/echo-react', () => ({ useEcho: vi.fn() }));

const openPage = (kind: TransferKindEnum, status: TransferStatusEnum) => {
    const run: TransferRun = {
        id: 'run-1',
        kind,
        status,
        step: null,
        current: 0,
        total: 0,
        summary: null,
        error: null,
        url: null,
        is_active: false,
    };

    render(
        <StrictMode>
            <ImportExport run={run} latestExport={null} maxUploadBytes={1} />
        </StrictMode>,
    );
};

beforeEach(() => {
    sessionStorage.clear();
    showToast.mockClear();
});
afterEach(cleanup);

it.each([TransferKindEnum.Import, TransferKindEnum.Export])(
    'shows one toast for a completed %s that this tab saw at work',
    (kind) => {
        sessionStorage.setItem('transfer-watched-run', 'run-1');

        openPage(kind, TransferStatusEnum.Completed);
        cleanup();
        openPage(kind, TransferStatusEnum.Completed);

        expect(showToast.mock.calls).toEqual([
            [{ status: 'success', message: `transfer.${kind}_done` }],
        ]);
        expect(screen.queryByText(`transfer.${kind}_done`)).toBeNull();
    },
);

it('shows no toast for a run that this tab did not see', () => {
    sessionStorage.setItem('transfer-watched-run', 'another-run');

    openPage(TransferKindEnum.Import, TransferStatusEnum.Completed);

    expect(showToast).not.toHaveBeenCalled();
});

it('keeps a failed run on the page', () => {
    sessionStorage.setItem('transfer-watched-run', 'run-1');

    openPage(TransferKindEnum.Import, TransferStatusEnum.Failed);

    expect(showToast).not.toHaveBeenCalled();
    expect(screen.getByText('transfer.import_failed')).toBeTruthy();
});
