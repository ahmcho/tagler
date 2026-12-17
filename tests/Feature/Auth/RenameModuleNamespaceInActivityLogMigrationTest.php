<?php

use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->collection = DB::connection('mongodb')->getCollection('activity_log');
    $this->collection->deleteMany([]);
    $this->migration = require base_path('src/Modules/Auth/Database/Migrations/2026_12_17_175230_rename_module_namespace_in_activity_log.php');
});

afterEach(function (): void {
    $this->collection->deleteMany([]);
});

test('up moves App\Modules class names to Tagler\Modules and keeps aliases', function (): void {
    $this->collection->insertMany([
        ['subject_type' => 'App\\Modules\\Auth\\Models\\Role', 'causer_type' => 'user'],
        ['subject_type' => 'App\\Modules\\Media\\Models\\Media', 'causer_type' => 'App\\Modules\\Auth\\Models\\Role'],
        ['subject_type' => 'page', 'causer_type' => null],
    ]);

    $this->migration->up();

    expect(DB::connection('mongodb')->table('activity_log')->pluck('subject_type')->all())
        ->toEqualCanonicalizing(['Tagler\\Modules\\Auth\\Models\\Role', 'Tagler\\Modules\\Media\\Models\\Media', 'page'])
        ->and(DB::connection('mongodb')->table('activity_log')->pluck('causer_type')->all())
        ->toEqualCanonicalizing(['user', 'Tagler\\Modules\\Auth\\Models\\Role', null]);
});

test('down restores the App\Modules class names', function (): void {
    $this->collection->insertOne(['subject_type' => 'Tagler\\Modules\\Auth\\Models\\Role', 'causer_type' => 'user']);

    $this->migration->down();

    expect(DB::connection('mongodb')->table('activity_log')->value('subject_type'))->toBe('App\\Modules\\Auth\\Models\\Role');
});
