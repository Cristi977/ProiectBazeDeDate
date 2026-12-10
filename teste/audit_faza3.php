<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$base = realpath(__DIR__ . '/..');
$paths = [
    'app/Services',
    'app/Exceptions',
    'app/Http/Controllers',
    'app/Http/Requests',
];

$failures = [];
$methodCount = 0;

foreach ($paths as $path) {
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base . '/' . $path));

    foreach ($files as $file) {
        if (! $file->isFile() || $file->getExtension() !== 'php') {
            continue;
        }

        $lineCount = count(file($file->getPathname()));
        $limit = str_contains($file->getPathname(), 'Http/Requests') ? 60 : 250;

        if ($lineCount > $limit) {
            $failures[] = "File over {$limit} lines ({$lineCount}): {$file->getPathname()}";
        }

        $relative = str_replace([$base . DIRECTORY_SEPARATOR, '.php'], ['', ''], realpath($file->getPathname()));
        $relative = str_replace(DIRECTORY_SEPARATOR, '\\', $relative);
        $class = 'App\\' . preg_replace('/^app\\\\/', '', $relative);

        if (! class_exists($class)) {
            $failures[] = "Class not found: {$class}";
            continue;
        }

        $reflection = new ReflectionClass($class);

        foreach ($reflection->getMethods() as $method) {
            if ($method->getDeclaringClass()->getName() !== $class) {
                continue;
            }

            $methodCount++;
            $length = $method->getEndLine() - $method->getStartLine() + 1;

            if ($length > 20) {
                $failures[] = "Method over 20 lines ({$length}): {$class}::{$method->getName()}";
            }

            foreach ($method->getParameters() as $parameter) {
                $type = $parameter->getType();

                if (! $type instanceof ReflectionNamedType || $type->isBuiltin()) {
                    continue;
                }

                $typeName = $type->getName();

                if (! class_exists($typeName) && ! interface_exists($typeName)) {
                    $failures[] = "Unresolved parameter type {$typeName}: {$class}::{$method->getName()}()";
                }
            }

            $returnType = $method->getReturnType();

            if ($returnType instanceof ReflectionNamedType && ! $returnType->isBuiltin()) {
                $returnName = $returnType->getName();

                if (! in_array($returnName, ['self', 'static', 'parent'], true)
                    && ! class_exists($returnName)
                    && ! interface_exists($returnName)) {
                    $failures[] = "Unresolved return type {$returnName}: {$class}::{$method->getName()}()";
                }
            }
        }
    }
}

foreach (['routes/web.php', 'config/role_permissions.php', 'bootstrap/app.php'] as $path) {
    $lineCount = count(file($base . '/' . $path));

    if ($lineCount > 250) {
        $failures[] = "File over 250 lines ({$lineCount}): {$path}";
    }
}

echo 'Methods checked: ' . $methodCount . PHP_EOL;

if ($failures === []) {
    echo 'PHASE 3 LIMITS PASSED' . PHP_EOL;
    exit(0);
}

foreach ($failures as $failure) {
    echo 'FAIL: ' . $failure . PHP_EOL;
}

exit(1);
