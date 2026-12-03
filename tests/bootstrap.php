<?php

require dirname(__DIR__).'/vendor/autoload.php';

$testPassword = getenv('TCMS_TEST_DB_PASSWORD');

if (! is_string($testPassword) || $testPassword === '') {
    throw new RuntimeException('Dedicated test database credentials are required.');
}

// Use only test-specific settings; never fall back to the app's DB credentials.
foreach ([
    'APP_ENV' => 'testing',
    'DB_CONNECTION' => 'mysql',
    'DB_HOST' => 'test-db',
    'DB_PORT' => '3306',
    'DB_DATABASE' => 'tcms_test',
    'DB_USERNAME' => 'tcms_test_user',
    'DB_PASSWORD' => $testPassword,
    'DB_URL' => '',
] as $name => $value) {
    putenv("{$name}={$value}");
    $_ENV[$name] = $value;
    $_SERVER[$name] = $value;
}
