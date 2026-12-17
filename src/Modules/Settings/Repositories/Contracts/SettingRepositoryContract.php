<?php

namespace Tagler\Modules\Settings\Repositories\Contracts;

use Illuminate\Support\Collection;
use Tagler\Modules\Settings\Enums\InputValueTypeEnum;
use Tagler\Modules\Settings\Models\Setting;

interface SettingRepositoryContract
{
    /**
     * @return Collection<string, Setting>
     */
    public function allKeyed(): Collection;

    public function updateOrCreate(string $key, InputValueTypeEnum $type, ?string $value): Setting;
}
