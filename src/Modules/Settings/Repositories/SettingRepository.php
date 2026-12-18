<?php

namespace Tagler\Modules\Settings\Repositories;

use Illuminate\Support\Collection;
use Tagler\Modules\Settings\Enums\InputValueTypeEnum;
use Tagler\Modules\Settings\Models\Setting;
use Tagler\Modules\Settings\Repositories\Contracts\SettingRepositoryContract;

class SettingRepository implements SettingRepositoryContract
{
    public function __construct(private readonly Setting $model) {}

    /**
     * @return Collection<string, Setting>
     */
    public function allKeyed(): Collection
    {
        return $this->model->newQuery()->get()->keyBy('key');
    }

    public function updateOrCreate(string $key, InputValueTypeEnum $type, ?string $value): Setting
    {
        return $this->model->newQuery()->updateOrCreate(
            ['key' => $key],
            ['type' => $type, 'value' => $value],
        );
    }
}
