import type { ReactNode } from 'react';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/tailgrids/core/card';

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
        <Card className={className}>
            <CardHeader>
                <CardTitle>{title}</CardTitle>
                <CardDescription>{description}</CardDescription>
            </CardHeader>
            <CardContent className="flex-1">
                {emptyText ? (
                    <p className="py-10 text-center text-sm">{emptyText}</p>
                ) : (
                    children
                )}
            </CardContent>
        </Card>
    );
}
