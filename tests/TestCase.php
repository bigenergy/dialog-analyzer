<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Проверка базы до того, как RefreshDatabase выполнит migrate:fresh.
     * Защищает рабочую базу, если тесты запустили с закэшированным конфигом (config:cache)
     * или без переменных из phpunit.xml.
     */
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        $connection = $app['config']->get('database.default');
        self::ensureTestingDatabase((string) $app['config']->get("database.connections.{$connection}.database"));

        return $app;
    }

    public static function ensureTestingDatabase(string $database): void
    {
        if (! str_ends_with($database, '_test')) {
            throw new RuntimeException("Тесты запускаются только на базе *_test, а сейчас «{$database}».");
        }
    }
}
