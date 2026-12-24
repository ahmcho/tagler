import { createInertiaApp } from '@inertiajs/react';
import { configureEcho } from '@laravel/echo-react';
import type { ComponentType } from 'react';
import { initializeTheme } from '@/hooks/use-appearance';
import AppLayout from '@/layouts/app-layout';
import AuthLayout from '@/layouts/auth-layout';
import SettingsLayout from '@/layouts/settings/layout';
import { setBackendPath } from '@/lib/backend-path';

configureEcho({
    broadcaster: 'reverb',
});

const fallbackAppName = import.meta.env.VITE_APP_NAME || 'Laravel';

const pages = import.meta.glob<{ default: ComponentType }>([
    './pages/**/*.tsx',
    './modules/*/pages/**/*.tsx',
]);

createInertiaApp({
    title: (title, page) => {
        const appName = page.props.name || fallbackAppName;

        return title ? `${title} - ${appName}` : appName;
    },
    resolve: async (name, page) => {
        if (page?.props.backendPath) {
            setBackendPath(page.props.backendPath);
        }

        const matches = Object.keys(pages).filter((path) =>
            path.endsWith(`/pages/${name}.tsx`),
        );

        if (matches.length !== 1) {
            throw new Error(
                `Page "${name}" matched ${matches.length} files. Each page name must be unique.`,
            );
        }

        return (await pages[matches[0]]()).default;
    },
    layout: (name) => {
        switch (true) {
            case name === 'welcome':
            case name === 'setup':
            case name.startsWith('errors/'):
                return null;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
            case name.startsWith('translations/'):
                return [AppLayout, SettingsLayout];
            default:
                return AppLayout;
        }
    },
    strictMode: true,
    defaults: {
        visitOptions: () => ({ viewTransition: true }),
    },
    progress: {
        color: '#3758f9',
    },
});

// This will set light / dark mode on load...
initializeTheme();
