<?php

namespace App\Support;

use App\Contracts\ModuleServiceContract;
use App\Enums\ModelStatusEnum;
use App\Enums\ModuleEnum;

/**
 * What `modules()` returns: one module, or all toggleable modules when no module is given.
 */
final readonly class ModuleSelection
{
    public function __construct(
        private ModuleServiceContract $service,
        private ?ModuleEnum $module = null,
    ) {}

    /**
     * True when every selected module is on.
     */
    public function isEnabled(): bool
    {
        return array_all($this->selected(), fn (ModuleEnum $module): bool => $this->service->isEnabled($module));
    }

    /**
     * True when every selected module is off. With some on and some off, this and isEnabled() are both false.
     */
    public function isDisabled(): bool
    {
        return array_all($this->selected(), fn (ModuleEnum $module): bool => ! $this->service->isEnabled($module));
    }

    /**
     * Returns false, and does nothing, for an always-on module.
     */
    public function enable(): bool
    {
        return $this->setStatus(ModelStatusEnum::Active);
    }

    /**
     * Returns false, and does nothing, for an always-on module.
     */
    public function disable(): bool
    {
        return $this->setStatus(ModelStatusEnum::Inactive);
    }

    /**
     * The data of the module, or a list with the data of each toggleable module.
     *
     * @return array<string, string|bool>|list<array<string, string|bool>>
     */
    public function info(): array
    {
        return $this->module !== null
            ? $this->service->info($this->module)
            : array_map($this->service->info(...), $this->selected());
    }

    /**
     * @return list<ModuleEnum>
     */
    private function selected(): array
    {
        return $this->module !== null ? [$this->module] : ModuleEnum::toggleable();
    }

    private function setStatus(ModelStatusEnum $status): bool
    {
        $changed = true;

        foreach ($this->selected() as $module) {
            $changed = $this->service->setStatus($module, $status) && $changed;
        }

        return $changed;
    }
}
