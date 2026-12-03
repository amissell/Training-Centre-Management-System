<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUpTraits()
    {
        $this->assertTestDatabaseIsIsolated();

        return parent::setUpTraits();
    }

    private function assertTestDatabaseIsIsolated(): void
    {
        $connection = config('database.connections.mysql');
        $testPassword = getenv('TCMS_TEST_DB_PASSWORD');

        if (config('database.default') !== 'mysql'
            || ($connection['host'] ?? null) !== 'test-db'
            || ($connection['database'] ?? null) !== 'tcms_test'
            || ($connection['username'] ?? null) !== 'tcms_test_user'
            || ! in_array($connection['url'] ?? null, [null, ''], true)
            || ! is_string($testPassword)
            || $testPassword === ''
            || ($connection['password'] ?? null) !== $testPassword) {
            throw new \RuntimeException('Unsafe PHPUnit database configuration; refusing test setup before database migrations.');
        }
    }
}
