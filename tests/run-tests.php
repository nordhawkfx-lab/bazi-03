<?php

declare(strict_types=1);

/**
 * Test Runner Ringan Portal BaZi Life Path
 */

require_once dirname(__DIR__) . '/vendor/autoload.php';

$failed = 0;
$passed = 0;
$total = 0;

$testFiles = [
    ...glob(__DIR__ . '/Unit/*Test.php') ?: [],
    ...glob(__DIR__ . '/Integration/*Test.php') ?: [],
];

echo "========================================================\n";
echo "   BAZI LIFE PATH PORTAL - TEST RUNNER (PHP " . PHP_VERSION . ")\n";
echo "========================================================\n\n";

foreach ($testFiles as $file) {
    require_once $file;
    $className = 'Tests\\' . basename(dirname($file)) . '\\' . basename($file, '.php');

    if (!class_exists($className)) {
        continue;
    }

    $ref = new ReflectionClass($className);
    $instance = $ref->newInstance();

    echo "Running {$className}...\n";

    foreach ($ref->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
        if (str_starts_with($method->getName(), 'test')) {
            $total++;
            $methodName = $method->getName();

            // Run setUp if exists
            if ($ref->hasMethod('setUp')) {
                $ref->getMethod('setUp')->invoke($instance);
            }

            try {
                $method->invoke($instance);
                echo "  [PASS] {$methodName}\n";
                $passed++;
            } catch (Throwable $e) {
                echo "  [FAIL] {$methodName}: {$e->getMessage()}\n";
                echo "         in {$e->getFile()}:{$e->getLine()}\n";
                $failed++;
            }

            // Run tearDown if exists
            if ($ref->hasMethod('tearDown')) {
                $ref->getMethod('tearDown')->invoke($instance);
            }
        }
    }
    echo "\n";
}

echo "========================================================\n";
echo "Hasil Pengujian: {$passed}/{$total} LULUS";
if ($failed > 0) {
    echo " ({$failed} GAGAL)";
}
echo "\n========================================================\n";

exit($failed > 0 ? 1 : 0);
