import {
    File,
    FileArchive,
    FileAudio,
    FileImage,
    FileText,
    FileType,
    FileVideo,
    Newspaper,
    Search,
    Settings,
    ShieldCheck,
} from 'lucide-react';
import type { LucideIcon, LucideProps } from 'lucide-react';

/**
 * The lucide icons the server names by string: `AllowedMimeTypesEnum::icon()` and
 * `SettingKeyEnum::tabIcon()`. Add a name here when one of them returns a new icon.
 * A static map, not `lucide-react/dynamic`: that entry makes Vite split every lucide icon
 * into its own file, and the dev server then loads all of them on each page.
 */
const icons: Record<string, LucideIcon> = {
    file: File,
    'file-archive': FileArchive,
    'file-audio': FileAudio,
    'file-image': FileImage,
    'file-text': FileText,
    'file-type': FileType,
    'file-video': FileVideo,
    newspaper: Newspaper,
    search: Search,
    settings: Settings,
    'shield-check': ShieldCheck,
};

/** Draws a lucide icon from its kebab-case name. An unknown name draws the plain file icon. */
export function NamedIcon({ name, ...props }: LucideProps & { name: string }) {
    const Icon = icons[name] ?? File;

    return <Icon {...props} />;
}
