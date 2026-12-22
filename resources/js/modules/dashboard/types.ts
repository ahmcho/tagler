import type { MediaUsage } from '@/modules/media/types';
import type { DashboardPeriodEnum, PostStatusEnum } from '@/types/generated';

export type ContentKey = 'users' | 'posts' | 'pages';

/** One day (`2026-12-22`) or month (`2026-12`). It has only the content that the user can see. */
export type TimelinePoint = { date: string } & Partial<
    Record<ContentKey, number>
>;

export type ActivityPoint = { date: string; entries: number };

/** Posts and pages use the same status values. A status without records is absent. */
export type StatusCounts = Partial<Record<`${PostStatusEnum}`, number>>;

export type TopPost = { id: number; title: string | null; view_count: number };

export type DashboardProps = {
    period: DashboardPeriodEnum;
    counts: Partial<Record<ContentKey, number>>;
    timeline: TimelinePoint[];
    statuses: Partial<Record<'posts' | 'pages', StatusCounts>>;
    topPosts: TopPost[] | null;
    mediaUsage: MediaUsage | null;
    activity: ActivityPoint[] | null;
};
