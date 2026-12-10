<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

try {
    Illuminate\Support\Facades\DB::unprepared(
        file_get_contents(__DIR__ . '/../db/seed/seed.sql')
    );
    echo 'SEED SQL OK' . PHP_EOL;
} catch (Throwable $exception) {
    echo 'SEED SQL FAILED: ' . $exception->getMessage() . PHP_EOL;
    exit(1);
}
