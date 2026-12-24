<?php

namespace Tests\Fixtures;

use App\Contracts\CustomStatusLabelsContract;
use App\Enums\ModelStatusEnum;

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
