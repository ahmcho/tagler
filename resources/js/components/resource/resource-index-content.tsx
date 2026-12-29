import type { ComponentType, ReactNode } from 'react';
import { useState } from 'react';
import type {
    DataTableBulkAction,
    DataTableColumn,
    DataTableFilter,
    DataTableRowAction,
    DataTableRowComponentProps,
    DataTableRowId,
    DataTableSearch,
} from '@/components/data-table';
import { DataTable } from '@/components/data-table';
import { isPermitted } from '@/components/data-table-menu';
import { Card, CardContent } from '@/components/tailgrids/core/card';
import { useCan } from '@/hooks/use-can';
import { useTranslations } from '@/hooks/use-translations';
import {
    ResourceConfirmDialog,
    createPendingConfirm,
} from './resource-confirm-dialog';
import type { PendingConfirm } from './resource-confirm-dialog';
import { ResourceFilterFields } from './resource-filter-fields';
import type {
    ResourceBulkAction,
    ResourceFilters,
    ResourcePagination,
    ResourceQuery,
    ResourceRowAction,
    ResourceSearch,
} from './types';
import { useResourceIndex } from './use-resource-index';

type ResourceIndexContentProps<Row> = {
    caption: string;
    /** Optional text above the table. The row count always shows in the pagination bar. */
    subtitle?: ReactNode;
    indexUrl: string;
    /** Prop name of the rows on the server, for example `roles`. */
    dataKey: string;
    query: ResourceQuery;
    pagination: ResourcePagination;
    rows: Row[];
    columns: DataTableColumn<Row>[];
    getRowId: (row: Row) => DataTableRowId;
    emptyState: ReactNode;
    defaultSortDirection?: 'asc' | 'desc';
    search?: ResourceSearch;
    /** Buttons before the Filter button, for example Import. */
    toolbarActions?: ReactNode;
    filters?: ResourceFilters;
    rowActions?: (row: Row) => ResourceRowAction<Row>[];
    bulkActions?: ResourceBulkAction[];
    /** Replaces the plain table row, for example with a sortable one. */
    rowComponent?: ComponentType<DataTableRowComponentProps>;
};

const noop = () => {};

type ResourceIndex = ReturnType<typeof useResourceIndex>;

function toDataTableSearch(
    search: ResourceSearch | undefined,
    index: ResourceIndex,
): DataTableSearch | undefined {
    if (!search) {
        return undefined;
    }

    return {
        value: index.searchValue,
        onChange: index.setSearchValue,
        onSubmit: index.applyFilters,
        placeholder: search.placeholder,
        label: search.label,
    };
}

function toDataTableFilter(
    filters: ResourceFilters | undefined,
    index: ResourceIndex,
): DataTableFilter | undefined {
    if (!filters) {
        return undefined;
    }

    return {
        title: filters.title,
        description: filters.description,
        activeCount: index.activeFilterCount,
        onApply: index.applyFilters,
        onReset: index.resetFilters,
        wide: filters.wide,
        children: (
            <ResourceFilterFields
                fields={filters.fields}
                wide={filters.wide}
                textValues={index.textValues}
                optionValues={index.optionValues}
                onTextChange={index.setTextValue}
                onOptionChange={index.setOptionValue}
            />
        ),
    };
}

function toDataTableRowActions<Row>(
    rowActions: ((row: Row) => ResourceRowAction<Row>[]) | undefined,
    requestRowAction: (row: Row, action: ResourceRowAction<Row>) => void,
): ((row: Row) => DataTableRowAction[]) | undefined {
    if (!rowActions) {
        return undefined;
    }

    return (row: Row) =>
        rowActions(row).map((action) => ({
            key: action.key,
            label: action.label,
            icon: action.icon,
            permission: action.permission,
            tone: action.tone,
            onAction: () => requestRowAction(row, action),
        }));
}

function toDataTableBulkActions(
    bulkActions: ResourceBulkAction[] | undefined,
    requestBulkAction: (
        ids: DataTableRowId[],
        action: ResourceBulkAction,
    ) => void,
): DataTableBulkAction[] | undefined {
    return bulkActions?.map((action) => ({
        key: action.key,
        label: action.label,
        icon: action.icon,
        permission: action.permission,
        tone: action.tone,
        onAction: (selectedRowIds) =>
            requestBulkAction([...selectedRowIds], action),
    }));
}

/**
 * The list part of a resource page: the card, the table with its search,
 * filters, sort and pagination, and the row and bulk actions with a confirm dialog.
 */
export function ResourceIndexContent<Row>({
    caption,
    subtitle,
    indexUrl,
    dataKey,
    query,
    pagination,
    rows,
    columns,
    getRowId,
    emptyState,
    defaultSortDirection,
    search,
    toolbarActions,
    filters,
    rowActions,
    bulkActions,
    rowComponent,
}: ResourceIndexContentProps<Row>) {
    const can = useCan();
    const t = useTranslations();
    const [pending, setPending] = useState<PendingConfirm | null>(null);
    const index = useResourceIndex({
        indexUrl,
        dataKey,
        query,
        fields: filters?.fields ?? [],
        search,
        defaultSortDirection,
    });

    // A user who may run no bulk action gets no checkboxes.
    const hasBulkActions = bulkActions?.some((action) =>
        isPermitted(action, can),
    );

    const requestRowAction = (row: Row, action: ResourceRowAction<Row>) => {
        if (!action.confirm) {
            action.onAction(row, { onFinish: noop });

            return;
        }

        setPending(
            createPendingConfirm(action.confirm, row, (options) =>
                action.onAction(row, options),
            ),
        );
    };

    const requestBulkAction = (
        ids: DataTableRowId[],
        action: ResourceBulkAction,
    ) => {
        if (!action.confirm) {
            action.onAction(ids, { onFinish: index.clearSelection });

            return;
        }

        setPending(
            createPendingConfirm(action.confirm, ids, (options) =>
                action.onAction(ids, options),
            ),
        );
    };

    const confirmPending = () => {
        if (pending === null) {
            return;
        }

        pending.run({
            onFinish: () => {
                setPending(null);
                index.clearSelection();
            },
        });
    };

    const dataTableRowActions = toDataTableRowActions(
        rowActions,
        requestRowAction,
    );
    const dataTableBulkActions = toDataTableBulkActions(
        bulkActions,
        requestBulkAction,
    );

    return (
        <>
            <Card className="gap-0 overflow-hidden p-0">
                <CardContent>
                    <DataTable
                        fullBleed
                        caption={caption}
                        subtitle={subtitle}
                        search={toDataTableSearch(search, index)}
                        toolbarActions={toolbarActions}
                        filter={toDataTableFilter(filters, index)}
                        bulkActions={dataTableBulkActions}
                        selection={
                            hasBulkActions
                                ? {
                                      selectedIds: index.selectedIds,
                                      onChange: index.setSelectedIds,
                                  }
                                : undefined
                        }
                        columns={columns}
                        rows={rows}
                        getRowId={getRowId}
                        emptyState={emptyState}
                        isLoading={index.isLoading}
                        sort={index.sort}
                        onSortChange={index.changeSort}
                        actionsHeader={
                            rowActions ? t('common.actions') : undefined
                        }
                        can={can}
                        rowActions={dataTableRowActions}
                        rowComponent={rowComponent}
                        pagination={{
                            currentPage: pagination.currentPage,
                            lastPage: pagination.lastPage,
                            onPageChange: index.changePage,
                            summary: t('common.total_entries', {
                                count: pagination.total,
                            }),
                        }}
                    />
                </CardContent>
            </Card>

            <ResourceConfirmDialog
                pending={pending}
                onClose={() => setPending(null)}
                onConfirm={confirmPending}
            />
        </>
    );
}
