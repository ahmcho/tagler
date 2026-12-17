<?php

namespace Tests\Feature\Crud\Fixtures;

use Tagler\Crud\Providers\ModuleServiceProvider;

class MismatchedModuleProvider extends ModuleServiceProvider
{
    protected array $repositories = [
        CrudParentRepositoryContract::class => CrudChild::class,
    ];
}
