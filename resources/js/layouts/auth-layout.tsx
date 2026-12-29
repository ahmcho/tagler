import { BrandMark } from '@/components/brand-mark';
import { FlashToaster } from '@/components/flash-toaster';
import type { AuthLayoutProps } from '@/types';

export default function AuthLayout({
    title = '',
    description = '',
    children,
}: AuthLayoutProps) {
    return (
        <main className="flex min-h-screen items-center justify-center bg-background-soft-50 px-4 py-10">
            <div className="w-full max-w-md">
                <div className="mb-8 flex justify-center">
                    <BrandMark />
                </div>

                <div className="rounded-2xl border border-base-200 bg-card-background-50 p-6">
                    <div className="mb-6 text-center">
                        <h1 className="mb-1 text-2xl font-semibold text-title-50">
                            {title}
                        </h1>
                        <p className="text-sm text-text-100">{description}</p>
                    </div>

                    {children}
                </div>
            </div>

            <FlashToaster />
        </main>
    );
}
