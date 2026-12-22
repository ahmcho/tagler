import type { ReactNode } from 'react';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/tailgrids/core/card';
import { cn } from '@/utils/cn';

type Props = {
    title: string;
    description: string;
    /** Shown in place of the children. */
    emptyText?: string | false;
    className?: string;
    children: ReactNode;
};

/** The frame of one dashboard graph. */
export function DashboardCard({
    title,
    description,
    emptyText,
    className,
    children,
}: Props) {
    return (
        <Card
            className={cn(
                'gap-6 border border-base-200 pb-6 md:min-w-0',
                className,
            )}
        >
            <CardHeader className="px-6 pt-6">
                <CardTitle className="text-lg md:text-lg">{title}</CardTitle>
                <CardDescription className="text-sm">
                    {description}
                </CardDescription>
            </CardHeader>
            <CardContent className="flex-1 px-6">
                {emptyText ? (
                    <p className="py-10 text-center text-sm">{emptyText}</p>
                ) : (
                    children
                )}
            </CardContent>
        </Card>
    );
}
