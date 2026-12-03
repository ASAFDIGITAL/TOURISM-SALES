<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Keep legacy unrelated tests focused on their own assertions; dedicated terms gate tests enable this explicitly.
        config()->set('app.enforce_terms_gate', false);
    }
}
