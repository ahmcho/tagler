import { useTranslations } from '@/hooks/use-translations';
import type { TopPost } from '../types';
import { DashboardCard } from './dashboard-card';

/** Horizontal bars of the posts with the most views. The server sends them in order, so the first one sets the scale. */
export function TopPosts({ posts }: { posts: TopPost[] }) {
    const t = useTranslations();
    const mostViews = posts[0]?.view_count ?? 0;

    return (
        <DashboardCard
            title={t('dashboard.top_posts')}
            description={t('dashboard.top_posts_hint')}
            emptyText={posts.length === 0 && t('dashboard.no_views')}
        >
            <ol className="flex flex-col gap-5">
                {posts.map((post) => (
                    <li key={post.id}>
                        <div className="mb-2 flex justify-between gap-4 text-sm">
                            <span className="truncate text-title-50">
                                {post.title ??
                                    t('dashboard.untitled_post', {
                                        id: post.id,
                                    })}
                            </span>
                            <span className="shrink-0">
                                {t('dashboard.views')}: {post.view_count}
                            </span>
                        </div>
                        <div
                            className="h-2 rounded-r bg-chart-2"
                            style={{
                                width: `${(post.view_count / mostViews) * 100}%`,
                            }}
                            aria-hidden
                        />
                    </li>
                ))}
            </ol>
        </DashboardCard>
    );
}
