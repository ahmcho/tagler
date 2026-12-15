import { Link } from '@inertiajs/react';
import { FieldLabel } from '@/components/tailgrids/core/field';

/**
 * The revision notice and list of an edit form, shared by pages and posts. A revision opens through the edit
 * address with `?revision={id}`.
 */

export type Revision = {
    id: number;
    created_at: string;
    user: string | null;
};

export type LoadedRevision = {
    id: number;
    created_at: string;
} | null;

export function RevisionNotice({
    editUrl,
    createdAt,
}: {
    editUrl: string;
    createdAt: string;
}) {
    return (
        <div
            role="status"
            className="flex flex-col gap-2 rounded-lg border border-base-300 bg-background-50 p-4 text-sm"
        >
            <p className="text-title-50">
                You are editing the version saved on {createdAt}. Nothing has
                changed yet. Save to make this version the current one.
            </p>
            <Link
                href={editUrl}
                className="w-fit text-primary-500 hover:underline"
            >
                Discard and show the current version
            </Link>
        </div>
    );
}

export function RevisionList({
    editUrl,
    revisions,
    openRevisionId,
}: {
    editUrl: string;
    revisions: Revision[];
    openRevisionId: number | null;
}) {
    if (revisions.length === 0) {
        return null;
    }

    return (
        <div className="flex flex-col gap-2">
            <FieldLabel>History</FieldLabel>
            <ul className="flex flex-col gap-2">
                {revisions.map((revision) => (
                    <li
                        key={revision.id}
                        className="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-base-300 px-3 py-2 text-sm"
                    >
                        <span className="text-title-50">
                            {revision.created_at}
                            {revision.user ? ` · ${revision.user}` : ''}
                        </span>
                        {revision.id === openRevisionId ? (
                            <span className="text-title-50">Open now</span>
                        ) : (
                            <Link
                                href={`${editUrl}?revision=${revision.id}`}
                                className="text-primary-500 hover:underline"
                            >
                                Open this version
                            </Link>
                        )}
                    </li>
                ))}
            </ul>
        </div>
    );
}
