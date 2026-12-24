import { NamedIcon } from '@/components/named-icon';
import {
    Card,
    CardContent,
    CardDescription,
    CardFooter,
    CardTitle,
} from '@/components/tailgrids/core/card';
import { Toggle } from '@/components/tailgrids/core/toggle';

/** One entry of `modules()->info()`. */
export type ModuleInfo = {
    name: string;
    title: string;
    description: string;
    icon: string;
    is_toggleable: boolean;
    is_enabled: boolean;
};

type Props = {
    modules: ModuleInfo[];
    onToggle: (module: ModuleInfo, enabled: boolean) => void;
};

/**
 * A grid of modules, each with a switch. It sends no request: the page decides if a change is saved at once or kept
 * until a later step. The number of columns follows the width of the container.
 */
export function ModuleCards({ modules, onToggle }: Props) {
    return (
        <div className="grid grid-cols-[repeat(auto-fill,minmax(min(16rem,100%),1fr))] gap-5">
            {modules.map((module) => (
                <Card
                    key={module.name}
                    className="gap-0 border border-base-200 md:min-w-0"
                >
                    <CardContent className="flex-1 pt-5 pb-9">
                        <NamedIcon
                            name={module.icon}
                            aria-hidden
                            className="size-10 text-primary-500"
                        />
                        <CardTitle className="mt-5 text-lg md:text-lg">
                            {module.title}
                        </CardTitle>
                        <CardDescription className="mt-3 text-sm">
                            {module.description}
                        </CardDescription>
                    </CardContent>
                    <CardFooter className="flex justify-end border-t border-base-200 py-5">
                        <Toggle
                            size="md"
                            aria-label={module.title}
                            checked={module.is_enabled}
                            disabled={!module.is_toggleable}
                            onChange={(event) =>
                                onToggle(module, event.target.checked)
                            }
                        />
                    </CardFooter>
                </Card>
            ))}
        </div>
    );
}
