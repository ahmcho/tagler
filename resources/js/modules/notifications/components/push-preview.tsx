import { usePage } from '@inertiajs/react';
import { Bell } from 'lucide-react';

/** About how a browser shows the notification. Each browser and system has its own look. */
export function PushPreview({ title, text }: { title: string; text: string }) {
    const { name } = usePage().props;

    return (
        <div className="flex max-w-sm items-start gap-3 rounded-lg border border-base-200 bg-background-50 p-4 shadow-sm">
            <Bell className="mt-0.5 size-5 shrink-0 text-text-100" />
            <div className="min-w-0 text-sm">
                <p className="font-medium break-words text-title-50">{title}</p>
                <p className="break-words text-text-50">{text}</p>
                <p className="mt-1 text-xs text-text-100">{name}</p>
            </div>
        </div>
    );
}
