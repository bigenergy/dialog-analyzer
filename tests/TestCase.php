<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Защита от RefreshDatabase на рабочей базе (например, при закэшированном конфиге).
        $database = (string) config('database.connections.'.config('database.default').'.database');

        if (! str_ends_with($database, '_test')) {
            throw new RuntimeException("Тесты запускаются только на базе *_test, а сейчас «{$database}».");
        }
    }
}
