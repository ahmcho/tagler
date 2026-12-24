import { usePage } from '@inertiajs/react';

/** The logo and the name of the application, from the settings. */
export function BrandMark({ className = '' }: { className?: string }) {
    const { name, logo } = usePage().props;

    return (
        <div className={`flex items-center gap-3 ${className}`.trim()}>
            <img
                src={logo}
                alt=""
                className="h-8 max-w-32 shrink-0 object-contain"
            />
            <span className="min-w-0 truncate text-2xl font-semibold text-gray-800 dark:text-white/90">
                {name}
            </span>
        </div>
    );
}
