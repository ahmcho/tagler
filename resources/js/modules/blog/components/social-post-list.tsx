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
import { GripVertical, Plus, Trash2 } from 'lucide-react';
import { useId, useState } from 'react';
import type { ReactNode } from 'react';
import { Button } from '@/components/tailgrids/core/button';
import { FieldDescription } from '@/components/tailgrids/core/field';
import { useTranslations } from '@/hooks/use-translations';
import { SocialPostFields } from '@/modules/blog/components/social-post-fields';
import type {
    SocialNetworkOption,
    SocialPostValue,
} from '@/modules/blog/components/social-post-fields';
import { errorsOfTab } from '@/modules/pages/components/content-form-errors';
import {
    ErrorMessage,
    errorFor,
} from '@/modules/pages/components/content-form-fields';
import { cn } from '@/utils/cn';

type Props = {
    networks: SocialNetworkOption[];
    /** The most linked posts the server accepts. */
    max: number;
    value: SocialPostValue[];
    onChange: (value: SocialPostValue[]) => void;
    errors: object;
    clearErrors: (keys: string[]) => void;
};

/**
 * The linked posts of a blog post, in display order. Drag a row by its handle (or focus the handle and use Space and
 * the arrow keys) to move it.
 */
export function SocialPostList({
    networks,
    max,
    value,
    onChange,
    errors,
    clearErrors,
}: Props) {
    const t = useTranslations();
    // One id for each row, in the order of `value`. They start at 1, because dnd-kit ignores the id 0.
    const [ids, setIds] = useState(() => value.map((_, index) => index + 1));
    // A stable id keeps the server-rendered accessibility ids equal to the client ones.
    const dndId = useId();
    const sensors = useSensors(
        useSensor(PointerSensor),
        useSensor(KeyboardSensor, {
            coordinateGetter: sortableKeyboardCoordinates,
        }),
    );

    /** Errors are stored by row number, so they are wrong after the rows change. */
    function changeRows(newIds: number[], newValue: SocialPostValue[]) {
        const errorKeys = Object.keys(errorsOfTab(errors, 'social'));

        if (errorKeys.length > 0) {
            clearErrors(errorKeys);
        }

        setIds(newIds);
        onChange(newValue);
    }

    function onDragEnd({ active, over }: DragEndEvent) {
        if (!over || active.id === over.id) {
            return;
        }

        const from = ids.indexOf(Number(active.id));
        const to = ids.indexOf(Number(over.id));

        changeRows(arrayMove(ids, from, to), arrayMove(value, from, to));
    }

    return (
        <div className="flex flex-col gap-6">
            <FieldDescription>{t('posts.social.list_help')}</FieldDescription>

            {value.length === 0 ? (
                <FieldDescription>{t('posts.social.empty')}</FieldDescription>
            ) : (
                <DndContext
                    id={dndId}
                    sensors={sensors}
                    collisionDetection={closestCenter}
                    onDragEnd={onDragEnd}
                >
                    <SortableContext
                        items={ids}
                        strategy={verticalListSortingStrategy}
                    >
                        <ol className="flex flex-col gap-4">
                            {value.map((socialPost, index) => (
                                <SortableRow
                                    key={ids[index]}
                                    id={ids[index]}
                                    number={index + 1}
                                    onRemove={() =>
                                        changeRows(
                                            ids.toSpliced(index, 1),
                                            value.toSpliced(index, 1),
                                        )
                                    }
                                >
                                    <SocialPostFields
                                        networks={networks}
                                        value={socialPost}
                                        onChange={(changed) =>
                                            onChange(value.with(index, changed))
                                        }
                                        errors={{
                                            network: errorFor(
                                                errors,
                                                `social_posts.${index}.network`,
                                            ),
                                            url: errorFor(
                                                errors,
                                                `social_posts.${index}.url`,
                                            ),
                                        }}
                                    />
                                </SortableRow>
                            ))}
                        </ol>
                    </SortableContext>
                </DndContext>
            )}

            <ErrorMessage message={errorFor(errors, 'social_posts')} />

            <div>
                <Button
                    appearance="outline"
                    disabled={value.length >= max}
                    onPress={() => {
                        setIds([...ids, Math.max(0, ...ids) + 1]);
                        onChange([...value, { network: null, url: '' }]);
                    }}
                >
                    <Plus className="size-4" />
                    {t('posts.social.add')}
                </Button>
            </div>
        </div>
    );
}

function SortableRow({
    id,
    number,
    onRemove,
    children,
}: {
    id: number;
    number: number;
    onRemove: () => void;
    children: ReactNode;
}) {
    const {
        attributes,
        listeners,
        setNodeRef,
        setActivatorNodeRef,
        transform,
        transition,
        isDragging,
    } = useSortable({ id });
    const t = useTranslations();

    return (
        <li
            ref={setNodeRef}
            style={{
                transform: CSS.Translate.toString(transform),
                transition,
            }}
            className={cn(
                'flex flex-col gap-4 rounded-lg border border-base-300 bg-background-50 p-4',
                isDragging && 'relative z-10 shadow-md',
            )}
        >
            <div className="flex items-center gap-3">
                <button
                    ref={setActivatorNodeRef}
                    type="button"
                    aria-label={t('posts.social.move', { number })}
                    className="cursor-grab touch-none rounded p-1 text-text-50 focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:outline-none"
                    {...attributes}
                    {...listeners}
                >
                    <GripVertical className="size-4" />
                </button>
                <span className="min-w-0 flex-1 truncate text-sm font-medium text-title-50">
                    {t('posts.social.item', { number })}
                </span>
                <Button
                    variant="ghost"
                    iconOnly
                    aria-label={t('posts.social.remove', { number })}
                    onPress={onRemove}
                >
                    <Trash2 className="size-4" />
                </Button>
            </div>
            {children}
        </li>
    );
}
