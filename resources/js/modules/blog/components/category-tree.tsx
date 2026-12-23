import {
    closestCenter,
    DndContext,
    KeyboardCode,
    KeyboardSensor,
    PointerSensor,
    useSensor,
    useSensors,
} from '@dnd-kit/core';
import type {
    DragEndEvent,
    DragMoveEvent,
    KeyboardCoordinateGetter,
} from '@dnd-kit/core';
import {
    SortableContext,
    sortableKeyboardCoordinates,
    useSortable,
    verticalListSortingStrategy,
} from '@dnd-kit/sortable';
import { router } from '@inertiajs/react';
import { GripVertical } from 'lucide-react';
import { createContext, useContext, useId, useState } from 'react';
import type { ReactNode } from 'react';
import type { DataTableRowComponentProps } from '@/components/data-table-types';
import { showToast } from '@/components/flash-toaster';
import { TableRow } from '@/components/tailgrids/core/table';
import {
    applyMove,
    projectMove,
    TREE_INDENT,
    withoutDescendants,
} from '@/modules/blog/components/category-tree-moves';
import type {
    TreeMove,
    TreeNode,
} from '@/modules/blog/components/category-tree-moves';
import { reorder } from '@/routes/categories';
import { cn } from '@/utils/cn';

/** Up and down move between the rows. Left and right move one level. */
const treeKeyboardCoordinates: KeyboardCoordinateGetter = (event, args) => {
    const step = {
        [KeyboardCode.Left]: -TREE_INDENT,
        [KeyboardCode.Right]: TREE_INDENT,
    }[event.code];

    if (step === undefined) {
        return sortableKeyboardCoordinates(event, args);
    }

    event.preventDefault();

    return {
        ...args.currentCoordinates,
        x: args.currentCoordinates.x + step,
    };
};

function toMove({
    active,
    over,
    delta,
}: DragMoveEvent | DragEndEvent): TreeMove | null {
    return over === null
        ? null
        : {
              activeId: Number(active.id),
              overId: Number(over.id),
              offset: delta.x,
          };
}

/**
 * The unsaved order of a category tree. The rows are in tree order. New rows from the server replace the unsaved order.
 */
export function useCategoryTree<Node extends TreeNode>(savedRows: Node[]) {
    const [draft, setDraft] = useState({ savedRows, nodes: savedRows });
    const [move, setMove] = useState<TreeMove | null>(null);
    const [isSaving, setIsSaving] = useState(false);
    const nodes = draft.savedRows === savedRows ? draft.nodes : savedRows;

    const isDragging =
        move !== null && nodes.some((node) => node.id === move.activeId);
    const rows = isDragging
        ? withoutDescendants(nodes, move.activeId).map((node) =>
              node.id === move.activeId
                  ? { ...node, depth: projectMove(nodes, move).depth }
                  : node,
          )
        : nodes;

    return {
        rows,
        isSaving,
        isChanged: nodes.some(
            (node, index) =>
                node.id !== savedRows[index].id ||
                node.parent_id !== savedRows[index].parent_id,
        ),
        drag: (next: TreeMove | null) => setMove(next),
        drop: (last: TreeMove | null) => {
            setMove(null);

            if (last !== null) {
                setDraft({ savedRows, nodes: applyMove(nodes, last) });
            }
        },
        save: () =>
            router.put(
                reorder.url(),
                {
                    nodes: nodes.map(({ id, parent_id }) => ({
                        id,
                        parent_id,
                    })),
                },
                {
                    preserveScroll: true,
                    onStart: () => setIsSaving(true),
                    onError: (errors) =>
                        showToast({
                            status: 'error',
                            message: Object.values(errors)[0],
                        }),
                    onFinish: () => setIsSaving(false),
                },
            ),
    };
}

type CategoryTree = Pick<
    ReturnType<typeof useCategoryTree>,
    'rows' | 'drag' | 'drop'
>;

/** Makes the `CategoryTreeRow` rows inside it sortable. */
export function CategoryTreeDnd({
    tree,
    children,
}: {
    tree: CategoryTree;
    children: ReactNode;
}) {
    // A stable id keeps the server-rendered accessibility ids equal to the client ones.
    const dndId = useId();
    const sensors = useSensors(
        useSensor(PointerSensor),
        useSensor(KeyboardSensor, {
            coordinateGetter: treeKeyboardCoordinates,
        }),
    );

    return (
        <DndContext
            id={dndId}
            sensors={sensors}
            collisionDetection={closestCenter}
            onDragStart={({ active }) =>
                tree.drag({
                    activeId: Number(active.id),
                    overId: Number(active.id),
                    offset: 0,
                })
            }
            onDragMove={(event) => {
                const move = toMove(event);

                if (move !== null) {
                    tree.drag(move);
                }
            }}
            onDragEnd={(event) => tree.drop(toMove(event))}
            onDragCancel={() => tree.drop(null)}
        >
            <SortableContext
                items={tree.rows.map((row) => row.id)}
                strategy={verticalListSortingStrategy}
            >
                {children}
            </SortableContext>
        </DndContext>
    );
}

type SortableHandle = Pick<
    ReturnType<typeof useSortable>,
    'attributes' | 'listeners' | 'setActivatorNodeRef'
>;

const HandleContext = createContext<SortableHandle | null>(null);

/** A sortable table row. It moves only up and down, and the indent of the name shows the level. */
export function CategoryTreeRow({
    rowId,
    className,
    children,
}: DataTableRowComponentProps) {
    const {
        attributes,
        listeners,
        setNodeRef,
        setActivatorNodeRef,
        transform,
        transition,
        isDragging,
    } = useSortable({ id: rowId });

    return (
        <HandleContext value={{ attributes, listeners, setActivatorNodeRef }}>
            <TableRow
                ref={setNodeRef}
                style={{
                    transform: transform
                        ? `translateY(${transform.y}px)`
                        : undefined,
                    transition,
                }}
                className={cn(
                    className,
                    isDragging && 'relative z-10 bg-background-50 shadow-md',
                )}
            >
                {children}
            </TableRow>
        </HandleContext>
    );
}

export function CategoryTreeHandle({ label }: { label: string }) {
    const handle = useContext(HandleContext);

    return (
        <button
            ref={handle?.setActivatorNodeRef}
            type="button"
            aria-label={label}
            className="cursor-grab touch-none rounded p-1 text-text-50 focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:outline-none"
            {...handle?.attributes}
            {...handle?.listeners}
        >
            <GripVertical className="size-4" />
        </button>
    );
}
