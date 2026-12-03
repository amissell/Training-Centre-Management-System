<?php

use App\Exceptions\BusinessRuleViolation;
use App\Services\EnrollmentService;

require dirname(__DIR__, 2).'/vendor/autoload.php';

$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

try {
    app(EnrollmentService::class)->enroll((int) $argv[1], (int) $argv[2]);
    fwrite(STDOUT, 'enrolled');
    exit(0);
} catch (BusinessRuleViolation $exception) {
    fwrite(STDOUT, $exception->getMessage());
    exit(2);
}
