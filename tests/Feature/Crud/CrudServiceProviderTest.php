<?php

use Tagler\Crud\Providers\CrudServiceProvider;

it('registers the crud service provider', function (): void {
    expect(app()->getProviders(CrudServiceProvider::class))->not->toBeEmpty();
});

it('loads the crud config defaults', function (): void {
    expect(config('crud.items_count_per_page'))->toBe(20)
        ->and(config('crud.max_items_count_per_page'))->toBe(100);
});
