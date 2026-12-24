<?php

namespace Tests;

use App\Http\Middleware\RedirectToSetup;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Laravel\Fortify\Features;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Most tests start without a user. SetupTest turns this middleware on again.
        $this->withoutMiddleware(RedirectToSetup::class);

        // RefreshDatabase only resets SQL. The activity log lives in MongoDB.
        DB::connection('mongodb')->getCollection('activity_log')->deleteMany([]);
    }

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }
}
