<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\TestCase as AppTestCase;

class TestDatabaseGuardTest extends TestCase
{
    public function test_working_database_is_refused(): void
    {
        $this->expectException(RuntimeException::class);
        AppTestCase::ensureTestingDatabase('dialogs');
    }

    public function test_testing_database_is_accepted(): void
    {
        AppTestCase::ensureTestingDatabase('dialogs_test');
        $this->addToAssertionCount(1);
    }
}
