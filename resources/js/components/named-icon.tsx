import {
    ArrowLeftRight,
    Bell,
    Brush,
    File,
    FileArchive,
    FileAudio,
    FileCode,
    FileImage,
    FileText,
    FileType,
    FileVideo,
    Images,
    Languages,
    LayoutGrid,
    LayoutTemplate,
    Newspaper,
    Palette,
    Puzzle,
    Search,
    Settings,
    ShieldCheck,
} from 'lucide-react';
import type { LucideIcon, LucideProps } from 'lucide-react';

/**
 * The lucide icons the server names by string: `AllowedMimeTypesEnum::icon()`,
 * `ModuleEnum::icon()`, `SettingKeyEnum::tabIcon()` and `ThemeSourceTypeEnum::icon()`. Add a name here when one of them returns a new icon.
 * A static map, not `lucide-react/dynamic`: that entry makes Vite split every lucide icon
 * into its own file, and the dev server then loads all of them on each page.
 */
const icons: Record<string, LucideIcon> = {
    'arrow-left-right': ArrowLeftRight,
    bell: Bell,
    brush: Brush,
    file: File,
    'file-archive': FileArchive,
    'file-audio': FileAudio,
    'file-code': FileCode,
    'file-image': FileImage,
    'file-text': FileText,
    'file-type': FileType,
    'file-video': FileVideo,
    images: Images,
    languages: Languages,
    'layout-grid': LayoutGrid,
    'layout-template': LayoutTemplate,
    newspaper: Newspaper,
    palette: Palette,
    puzzle: Puzzle,
    search: Search,
    settings: Settings,
    'shield-check': ShieldCheck,
};

/** Draws a lucide icon from its kebab-case name. An unknown name draws the plain file icon. */
export function NamedIcon({ name, ...props }: LucideProps & { name: string }) {
    const Icon = icons[name] ?? File;

    return <Icon {...props} />;
}
