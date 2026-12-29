import {
    closestCenter,
    DndContext,
    KeyboardSensor,
    PointerSensor,
    pointerWithin,
    useSensor,
    useSensors,
} from '@dnd-kit/core';
import type {
    CollisionDetection,
    DragEndEvent,
    KeyboardCoordinateGetter,
} from '@dnd-kit/core';
import { arrayMove, SortableContext, useSortable } from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';
import { GripVertical } from 'lucide-react';
import { useId } from 'react';
import type { ReactNode } from 'react';
import { useTranslations } from '@/hooks/use-translations';
import { cn } from '@/utils/cn';
import type { WidgetId } from '../lib/widget-order';

export type Widget = {
    /** Used in the accessible name of the drag handle. */
    title: string;
    fullWidth?: boolean;
    /** The widget is a row of cards. The handle goes above it, so that it does not look like a part of one card. */
    isCardRow?: boolean;
    content: ReactNode;
};

type Props = {
    /** Every widget, also the hidden ones, so that they keep their place. */
    order: WidgetId[];
    onOrderChange: (order: WidgetId[]) => void;
    /** A widget that the user cannot see has a falsy value. */
    widgets: Record<WidgetId, Widget | false | null>;
};

const STEPS: Record<string, number> = {
    ArrowUp: -1,
    ArrowLeft: -1,
    ArrowDown: 1,
    ArrowRight: 1,
};

/**
 * An arrow key puts the dragged widget on the previous or next one. The getter of dnd-kit goes by distance, and cannot
 * reach every widget when their sizes differ.
 */
const stepThroughOrder: KeyboardCoordinateGetter = (
    event,
    { context: { over, droppableRects } },
) => {
    const step = STEPS[event.code];

    if (!step) {
        return;
    }

    event.preventDefault();

    const items: WidgetId[] = over?.data.current?.sortable.items ?? [];
    const target = items[items.indexOf(over?.id as WidgetId) + step];
    const rect = target && droppableRects.get(target);

    return rect ? { x: rect.left, y: rect.top } : undefined;
};

/** The widget under the pointer. The keyboard has no pointer, so it uses the widget with the nearest top left corner. */
const detectCollision: CollisionDetection = (args) => {
    if (args.pointerCoordinates) {
        const underPointer = pointerWithin(args);

        return underPointer.length > 0 ? underPointer : closestCenter(args);
    }

    const { left, top } = args.collisionRect;

    return args.droppableContainers
        .flatMap(({ id }) => {
            const rect = args.droppableRects.get(id);

            return rect
                ? { id, distance: Math.hypot(rect.left - left, rect.top - top) }
                : [];
        })
        .sort((a, b) => a.distance - b.distance);
};

/** The widgets differ in size, so they stay in place until the drop. An outline shows the target. */
const keepInPlace = () => null;

/**
 * The dashboard grid. Drag a widget by its handle (or focus the handle and use Space and the arrow keys) to move it.
 */
export function SortableWidgets({ order, onOrderChange, widgets }: Props) {
    // A stable id keeps the server-rendered accessibility ids equal to the client ones.
    const dndId = useId();
    const sensors = useSensors(
        useSensor(PointerSensor),
        useSensor(KeyboardSensor, {
            coordinateGetter: stepThroughOrder,
        }),
    );
    const visible = order.filter((id) => widgets[id]);

    function onDragEnd({ active, over }: DragEndEvent) {
        if (!over || active.id === over.id) {
            return;
        }

        onOrderChange(
            arrayMove(
                order,
                order.indexOf(active.id as WidgetId),
                order.indexOf(over.id as WidgetId),
            ),
        );
    }

    return (
        <DndContext
            id={dndId}
            sensors={sensors}
            collisionDetection={detectCollision}
            onDragEnd={onDragEnd}
        >
            <SortableContext items={visible} strategy={keepInPlace}>
                <div className="grid gap-6 xl:grid-cols-2">
                    {visible.map((id) => {
                        const widget = widgets[id];

                        return (
                            widget && (
                                <SortableWidget
                                    key={id}
                                    id={id}
                                    widget={widget}
                                    movable={visible.length > 1}
                                />
                            )
                        );
                    })}
                </div>
            </SortableContext>
        </DndContext>
    );
}

function SortableWidget({
    id,
    widget,
    movable,
}: {
    id: WidgetId;
    widget: Widget;
    movable: boolean;
}) {
    const {
        attributes,
        listeners,
        setNodeRef,
        setActivatorNodeRef,
        transform,
        transition,
        isDragging,
        isOver,
    } = useSortable({ id });
    const t = useTranslations();

    return (
        <div
            ref={setNodeRef}
            style={{
                transform: CSS.Translate.toString(transform),
                transition,
            }}
            className={cn(
                'relative grid min-w-0 grid-cols-1 rounded-2xl',
                widget.fullWidth && 'xl:col-span-2',
                isDragging && 'z-10 opacity-80 shadow-md',
                isOver &&
                    !isDragging &&
                    'outline-2 outline-offset-2 outline-primary-500',
            )}
        >
            {movable && (
                <button
                    ref={setActivatorNodeRef}
                    type="button"
                    aria-label={t('dashboard.move_widget', {
                        name: widget.title,
                    })}
                    className={cn(
                        'absolute left-1/2 flex h-6 w-10 -translate-x-1/2 cursor-grab touch-none items-center justify-center rounded-md text-text-100 hover:bg-background-soft-50 active:cursor-grabbing',
                        widget.isCardRow ? 'bottom-full' : 'top-0',
                    )}
                    {...attributes}
                    {...listeners}
                >
                    <GripVertical className="size-4 rotate-90" aria-hidden />
                </button>
            )}
            {widget.content}
        </div>
    );
}
