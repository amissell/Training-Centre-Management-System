<?php

require dirname(__DIR__).'/vendor/autoload.php';

// PHPUnit must never inherit the application's live database name.
foreach ([
    'DB_CONNECTION' => 'mysql',
    'DB_HOST' => 'db',
    'DB_PORT' => '3306',
    'DB_DATABASE' => 'tcms_test',
] as $name => $value) {
    putenv("{$name}={$value}");
    $_ENV[$name] = $value;
    $_SERVER[$name] = $value;
}
