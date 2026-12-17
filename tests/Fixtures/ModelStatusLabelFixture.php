<?php

namespace Tests\Fixtures;

use Tagler\Modules\Auth\Enums\ModelStatusEnum;
use Tagler\Modules\Auth\Models\Contracts\CustomStatusLabelsContract;

class ModelStatusLabelFixture implements CustomStatusLabelsContract
{
    /**
     * @return array<int, string>
     */
    public static function statusLabels(): array
    {
        return [
            ModelStatusEnum::Inactive->value => 'Passive',
        ];
    }
}
