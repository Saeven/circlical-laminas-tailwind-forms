<?php

/**
 * Fails the build when clover line or method coverage drops below a threshold.
 *
 * Usage: php coverage-check.php <clover.xml> [minimum-percent]
 */

declare(strict_types=1);

$file = $argv[1] ?? 'build/coverage/clover.xml';
$minimum = (float) ($argv[2] ?? 100);

if (!is_file($file)) {
    fwrite(STDERR, "Coverage report not found: {$file}\n");
    exit(1);
}

$xml = simplexml_load_file($file);
if ($xml === false) {
    fwrite(STDERR, "Could not parse coverage report: {$file}\n");
    exit(1);
}

$metrics = $xml->project->metrics;
$failed = false;

foreach (['statements' => 'Lines', 'methods' => 'Methods'] as $attribute => $label) {
    $total = (int) $metrics[$attribute];
    $covered = (int) $metrics['covered' . $attribute];
    $percent = $total === 0 ? 100.0 : $covered / $total * 100;

    printf("%-8s %6.2f%% (%d/%d), minimum %.2f%%\n", $label . ':', $percent, $covered, $total, $minimum);

    if ($total === 0 || $percent < $minimum) {
        $failed = true;
    }
}

exit($failed ? 1 : 0);
