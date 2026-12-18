import {
    closestCenter,
    DndContext,
    KeyboardSensor,
    PointerSensor,
    useSensor,
    useSensors,
} from '@dnd-kit/core';
import type { DragEndEvent } from '@dnd-kit/core';
import {
    arrayMove,
    SortableContext,
    sortableKeyboardCoordinates,
    useSortable,
    verticalListSortingStrategy,
} from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';
import { router } from '@inertiajs/react';
import { GripVertical, Save } from 'lucide-react';
import { useId, useState } from 'react';
import { Button } from '@/components/tailgrids/core/button';
import {
    FieldDescription,
    FieldLabel,
} from '@/components/tailgrids/core/field';
import { useTranslations } from '@/hooks/use-translations';
import type { ContentStatus } from '@/modules/pages/components/content-form-fields';
import { PageStatusBadge } from '@/modules/pages/components/page-status-badge';
import { edit as editPost } from '@/routes/posts';
import { reorder } from '@/routes/series';
import { cn } from '@/utils/cn';

export type SeriesPart = {
    id: number;
    title: string;
    position: number | null;
    status: ContentStatus;
    is_live: boolean;
    publish_date: string | null;
};

/**
 * The parts of a series in reading order. Drag a row by its handle (or focus the handle and use Space and the
 * arrow keys) to move it, then save. Every position is sent in one request.
 */
export function SeriesParts({
    seriesId,
    parts,
}: {
    seriesId: number;
    parts: SeriesPart[];
}) {
    const t = useTranslations();
    const [order, setOrder] = useState(parts);
    const [saving, setSaving] = useState(false);
    // A stable id keeps the server-rendered accessibility ids equal to the client ones.
    const dndId = useId();
    const sensors = useSensors(
        useSensor(PointerSensor),
        useSensor(KeyboardSensor, {
            coordinateGetter: sortableKeyboardCoordinates,
        }),
    );
    const changed = order.some((part, index) => part.id !== parts[index]?.id);

    function onDragEnd({ active, over }: DragEndEvent) {
        if (!over || active.id === over.id) {
            return;
        }

        setOrder((current) =>
            arrayMove(
                current,
                current.findIndex((part) => part.id === active.id),
                current.findIndex((part) => part.id === over.id),
            ),
        );
    }

    function save() {
        router.put(
            reorder.url(seriesId),
            { ids: order.map((part) => part.id) },
            {
                preserveScroll: true,
                onStart: () => setSaving(true),
                onFinish: () => setSaving(false),
            },
        );
    }

    return (
        <div className="flex flex-col gap-3">
            <FieldLabel>{t('series.parts')}</FieldLabel>
            {order.length === 0 ? (
                <FieldDescription>{t('series.parts_empty')}</FieldDescription>
            ) : (
                <>
                    <FieldDescription>
                        {t('series.parts_help')}
                    </FieldDescription>
                    <DndContext
                        id={dndId}
                        sensors={sensors}
                        collisionDetection={closestCenter}
                        onDragEnd={onDragEnd}
                    >
                        <SortableContext
                            items={order.map((part) => part.id)}
                            strategy={verticalListSortingStrategy}
                        >
                            <ol className="flex flex-col gap-2">
                                {order.map((part, index) => (
                                    <SortableRow
                                        key={part.id}
                                        part={part}
                                        number={index + 1}
                                    />
                                ))}
                            </ol>
                        </SortableContext>
                    </DndContext>
                    <div className="flex justify-end">
                        <Button
                            appearance="outline"
                            onPress={save}
                            disabled={!changed || saving}
                            pending={saving}
                        >
                            <Save className="size-4" />
                            {t('series.save_order')}
                        </Button>
                    </div>
                </>
            )}
        </div>
    );
}

function SortableRow({ part, number }: { part: SeriesPart; number: number }) {
    const {
        attributes,
        listeners,
        setNodeRef,
        setActivatorNodeRef,
        transform,
        transition,
        isDragging,
    } = useSortable({ id: part.id });
    const t = useTranslations();

    return (
        <li
            ref={setNodeRef}
            style={{
                transform: CSS.Transform.toString(transform),
                transition,
            }}
            className={cn(
                'flex items-center gap-3 rounded-lg border border-base-300 bg-background-50 px-3 py-2 text-sm',
                isDragging && 'relative z-10 shadow-md',
            )}
        >
            <button
                ref={setActivatorNodeRef}
                type="button"
                aria-label={t('series.move_part', {
                    number,
                    title: part.title,
                })}
                className="cursor-grab rounded p-1 text-text-50 focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:outline-none"
                {...attributes}
                {...listeners}
            >
                <GripVertical className="size-4" />
            </button>
            <span className="w-8 shrink-0 font-medium text-title-50">
                {number}.
            </span>
            <a
                href={editPost.url(part.id)}
                className="min-w-0 flex-1 truncate text-primary-500 hover:underline"
            >
                {part.title}
            </a>
            <span className="hidden text-text-50 sm:inline">
                {part.publish_date ?? ''}
            </span>
            <PageStatusBadge status={part.status} />
        </li>
    );
}
