<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use Laravel\Fortify\Features;

abstract class TestCase extends BaseTestCase
{
    /**
     * Symfony's test requests claim an English browser by default; Rappelo's
     * users are mostly French-speaking, so tests browse in French unless
     * they say otherwise.
     */
    protected function setUp(): void
    {
        parent::setUp();

        // No test may reach a real provider by accident.
        Http::preventStrayRequests();

        $this->withHeader('Accept-Language', 'fr-BE,fr;q=0.9');
    }

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }
}
