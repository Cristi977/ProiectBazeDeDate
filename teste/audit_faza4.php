<?php

$base = realpath(__DIR__ . '/..');
$failures = [];

function filesIn(string $directory, string $suffix): array
{
    $files = [];
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory));

    foreach ($iterator as $file) {
        if ($file->isFile() && str_ends_with($file->getFilename(), $suffix)) {
            $files[] = $file->getPathname();
        }
    }

    return $files;
}

function stripJs(string $code): string
{
    $output = '';
    $length = strlen($code);
    $state = 'code';

    for ($i = 0; $i < $length; $i++) {
        $char = $code[$i];
        $next = $i + 1 < $length ? $code[$i + 1] : '';

        if ($state === 'code') {
            if ($char === '/' && $next === '/') {
                $state = 'line';
                $output .= '  ';
                $i++;
                continue;
            }
            if ($char === '/' && $next === '*') {
                $state = 'block';
                $output .= '  ';
                $i++;
                continue;
            }
            if ($char === "'" || $char === '"' || $char === '`') {
                $state = $char;
                $output .= ' ';
                continue;
            }
            $output .= $char;
            continue;
        }

        if ($state === 'line') {
            $state = $char === "\n" ? 'code' : 'line';
            $output .= $char === "\n" ? "\n" : ' ';
            continue;
        }

        if ($state === 'block') {
            if ($char === '*' && $next === '/') {
                $state = 'code';
                $output .= '  ';
                $i++;
                continue;
            }
            $output .= $char === "\n" ? "\n" : ' ';
            continue;
        }

        if ($char === '\\') {
            $output .= '  ';
            $i++;
            continue;
        }

        if ($char === $state) {
            $state = 'code';
            $output .= ' ';
            continue;
        }

        $output .= $char === "\n" ? "\n" : ' ';
    }

    return $output;
}

function closingBraceLine(string $code, int $braceOffset): int
{
    $depth = 0;
    $length = strlen($code);

    for ($i = $braceOffset; $i < $length; $i++) {
        if ($code[$i] === '{') {
            $depth++;
        }

        if ($code[$i] === '}') {
            $depth--;

            if ($depth === 0) {
                return substr_count(substr($code, 0, $i), "\n") + 1;
            }
        }
    }

    return -1;
}

$bladeFiles = filesIn($base . '/resources/views', 'blade.php');
$cssFiles = glob($base . '/public/css/*.css');
$jsFiles = glob($base . '/public/js/*.js');

foreach ($bladeFiles as $file) {
    $lines = count(file($file));

    if ($lines > 250) {
        $failures[] = "Blade over 250 lines ({$lines}): {$file}";
    }
}

foreach ($cssFiles as $file) {
    $lines = count(file($file));

    if ($lines > 200) {
        $failures[] = "CSS over 200 lines ({$lines}): {$file}";
    }
}

foreach ($jsFiles as $file) {
    $lines = count(file($file));

    if ($lines > 150) {
        $failures[] = "JS over 150 lines ({$lines}): {$file}";
    }

    $source = file_get_contents($file);
    $stripped = stripJs($source);

    preg_match_all('/\bfunction\s+([A-Za-z_$][A-Za-z0-9_$]*)\s*\(/', $stripped, $matches, PREG_OFFSET_CAPTURE);

    foreach ($matches[1] as $index => $match) {
        $name = $match[0];
        $functionOffset = $matches[0][$index][1];
        $braceOffset = strpos($stripped, '{', $functionOffset + strlen($matches[0][$index][0]));

        if ($braceOffset === false) {
            $failures[] = "Missing body for JS function {$name} in {$file}";
            continue;
        }

        $startLine = substr_count(substr($stripped, 0, $functionOffset), "\n") + 1;
        $endLine = closingBraceLine($stripped, $braceOffset);
        $length = $endLine - $startLine + 1;

        if ($endLine === -1 || $length > 20) {
            $failures[] = "JS function over 20 lines ({$length}): {$name} in {$file}";
        }
    }

    preg_match_all('/=>\s*\{/', $stripped, $arrows, PREG_OFFSET_CAPTURE);

    foreach ($arrows[0] as $arrow) {
        $arrowOffset = $arrow[1];
        $braceOffset = $arrowOffset + strpos($arrow[0], '{');
        $startLine = substr_count(substr($stripped, 0, $arrowOffset), "\n") + 1;
        $endLine = closingBraceLine($stripped, $braceOffset);
        $length = $endLine - $startLine + 1;

        if ($endLine === -1 || $length > 20) {
            $failures[] = "JS arrow body over 20 lines ({$length}): {$file}";
        }
    }
}

$scanned = array_merge($bladeFiles, $cssFiles, $jsFiles);
$externalPatterns = [
    '/https?:\/\//i',
    '/\b(?:bootstrap|tailwind|jquery|alpine|vue|react|vite)\b/i',
    '/\b(?:cdnjs|jsdelivr|unpkg)\b/i',
    '/@import\s+url/i',
];

foreach ($scanned as $file) {
    $source = file_get_contents($file);

    foreach ($externalPatterns as $pattern) {
        if (preg_match($pattern, $source)) {
            $failures[] = "External dependency reference in {$file}";
            break;
        }
    }
}

$layout = file_get_contents($base . '/resources/views/layouts/app.blade.php');
preg_match_all("/asset\\('((?:css|js)\\/[^']+)'\\)/", $layout, $assets);

foreach ($assets[1] as $asset) {
    if (! is_file($base . '/public/' . $asset)) {
        $failures[] = "Missing asset: public/{$asset}";
    }
}

$controllers = glob($base . '/app/Http/Controllers/*.php');
$viewNames = [];

foreach ($controllers as $controller) {
    preg_match_all("/view\\('([^']+)'/", file_get_contents($controller), $matches);
    $viewNames = array_merge($viewNames, $matches[1]);
}

foreach ($bladeFiles as $blade) {
    $source = file_get_contents($blade);
    preg_match_all("/@(?:extends|include)\\('([^']+)'/", $source, $matches);
    $viewNames = array_merge($viewNames, $matches[1]);
}

foreach (array_unique($viewNames) as $viewName) {
    $path = $base . '/resources/views/' . str_replace('.', '/', $viewName) . '.blade.php';

    if (! is_file($path)) {
        $failures[] = "Missing view: {$viewName}";
    }
}

echo 'Blade files: ' . count($bladeFiles)
    . ' | CSS files: ' . count($cssFiles)
    . ' | JS files: ' . count($jsFiles) . PHP_EOL;

if ($failures === []) {
    echo 'PHASE 4 STRUCTURE PASSED' . PHP_EOL;
    exit(0);
}

foreach ($failures as $failure) {
    echo 'FAIL: ' . $failure . PHP_EOL;
}

exit(1);
