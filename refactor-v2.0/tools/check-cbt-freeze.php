<?php

declare(strict_types=1);

/**
 * CBT freeze checker (refactor-v2.0).
 *
 * Compares current CBT-area files against the recorded SHA-256 baseline.
 * Read-only: does not modify any file.
 *
 * Usage:
 *   php refactor-v2.0/tools/check-cbt-freeze.php
 *   php refactor-v2.0/tools/check-cbt-freeze.php --manifest=refactor-v2.0/tools/cbt-freeze-manifest.json
 */

$root = dirname(__DIR__, 2);
$args = $argv ?? [];
$manifestPath = $root . DIRECTORY_SEPARATOR . 'refactor-v2.0' . DIRECTORY_SEPARATOR . 'tools' . DIRECTORY_SEPARATOR . 'cbt-freeze-manifest.json';
foreach ($args as $arg) {
    if (str_starts_with((string)$arg, '--manifest=')) {
        $manifestPath = (string)substr((string)$arg, strlen('--manifest='));
        if (!preg_match('#^([A-Za-z]:[\\\\/]|/)#', $manifestPath)) {
            $manifestPath = $root . DIRECTORY_SEPARATOR . $manifestPath;
        }
    }
}

if (!is_file($manifestPath)) {
    fwrite(STDERR, "FAIL: manifest not found: {$manifestPath}\n");
    exit(2);
}

$manifest = json_decode((string)file_get_contents($manifestPath), true);
if (!is_array($manifest) || !is_array($manifest['files'] ?? null)) {
    fwrite(STDERR, "FAIL: invalid manifest: {$manifestPath}\n");
    exit(2);
}

$changed = [];
$missing = [];
$ok = 0;

foreach ($manifest['files'] as $entry) {
    if (!is_array($entry)) {
        continue;
    }
    $rel = (string)($entry['path'] ?? '');
    $expected = (string)($entry['sha256'] ?? '');
    if ($rel === '' || $expected === '') {
        continue;
    }
    $abs = $root . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $rel);
    if (!is_file($abs)) {
        $missing[] = $rel;
        continue;
    }
    $actual = hash_file('sha256', $abs);
    if ($actual !== $expected) {
        $changed[] = $rel;
    } else {
        $ok++;
    }
}

$total = count($manifest['files']);
echo "CBT freeze check\n";
echo "Manifest: " . $manifestPath . "\n";
echo "Baseline commit: " . (string)($manifest['commit'] ?? '-') . "\n";
echo "Files checked: {$total}\n";
echo "OK: {$ok}\n";
echo "Changed: " . count($changed) . "\n";
echo "Missing: " . count($missing) . "\n";

if ($changed !== []) {
    echo "\nChanged files (CBT is LOCKED - do not keep these changes):\n";
    foreach ($changed as $path) {
        echo " - {$path}\n";
    }
}

if ($missing !== []) {
    echo "\nMissing files:\n";
    foreach ($missing as $path) {
        echo " - {$path}\n";
    }
}

if ($changed === [] && $missing === []) {
    echo "\nPASS: CBT area matches the freeze baseline.\n";
    exit(0);
}

echo "\nFAIL: CBT freeze baseline mismatch.\n";
exit(1);
