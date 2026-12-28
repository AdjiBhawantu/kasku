<?php

declare(strict_types=1);

/**
 * Unit test runner ringan tanpa dependency eksternal (PHPUnit tidak diperlukan).
 * Jalankan dengan: php tests/run.php
 */

require dirname(__DIR__) . '/bootstrap/app.php';
require __DIR__ . '/Unit/BusinessRulesTest.php';

$passed = 0;
$failed = 0;

function assertSameValue(mixed $expected, mixed $actual, string $label): void
{
    global $passed, $failed;
    if ($expected === $actual) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $failed++;
        echo "[FAIL] {$label}\n";
        echo "  Expected: " . var_export($expected, true) . "\n";
        echo "  Actual  : " . var_export($actual, true) . "\n";
    }
}

runBusinessRulesTests();

echo "\nRingkasan: {$passed} lulus, {$failed} gagal.\n";
exit($failed === 0 ? 0 : 1);
