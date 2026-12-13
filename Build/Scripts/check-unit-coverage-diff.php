#!/usr/bin/env php
<?php

/*
 * Copyright (c) 2025-2026 Lufox Digital GmbH
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

declare(strict_types=1);

use SebastianBergmann\Diff\Parser;

/*
 * Lists the Classes/ lines added or changed since a base ref that the unit
 * test coverage report marks as statements no unit test reached.
 *
 * Usage: check-unit-coverage-diff.php [<base>] [--clover=<file>] [--diff=<file>]
 *
 *   <base>          compared as git diff <base>...HEAD (default: $COVERAGE_DIFF_BASE,
 *                   else origin/main); committed changes only
 *   --clover=<file> clover report (default: .Build/logs/clover-unit.xml,
 *                   written by composer ci:coverage:unit)
 *   --diff=<file>   read a unified diff from <file> instead of running git
 *
 * Only lines the clover report lists as type="stmt" count; comments,
 * signatures and braces are not statements and are never reported.
 *
 * Exit codes: 0 all changed statements covered, 1 uncovered lines found,
 * 2 the diff or the clover report could not be read.
 */

$autoload = dirname(__DIR__, 2) . '/.Build/vendor/autoload.php';
if (!is_file($autoload)) {
    fwrite(STDERR, "Run composer install first: $autoload is missing.\n");
    exit(2);
}
require $autoload;

/**
 * @return never
 */
function fail(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(2);
}

/**
 * Added lines per file, keyed by new-side line number. sebastian/diff (a
 * PHPUnit dependency) parses the unified diff.
 *
 * @return array<string, array<int, string>>
 */
function parseAddedLines(string $diff): array
{
    $added = [];

    foreach ((new Parser())->parse($diff) as $fileDiff) {
        $path = $fileDiff->to();
        if (!str_starts_with($path, 'b/')) {
            // A deleted file (+++ /dev/null) has no new side.
            continue;
        }

        $path = substr($path, 2);
        foreach ($fileDiff->chunks() as $chunk) {
            $newLine = $chunk->end();
            foreach ($chunk->lines() as $line) {
                if ($line->isRemoved()) {
                    continue;
                }

                // The parser reports "\ No newline at end of file" as an unchanged
                // line; it counts on neither side.
                if ($line->isUnchanged() && str_starts_with($line->content(), '\\ No newline')) {
                    continue;
                }

                if ($line->isAdded()) {
                    $added[$path][$newLine] = $line->content();
                }

                ++$newLine;
            }
        }
    }

    return $added;
}

function gitDiff(string $base): string
{
    // nosemgrep: netresearch.php.lang.security.exec-use.exec-use -- argument array without a shell; the base ref cannot start with "-" (checked below)
    $process = proc_open(
        // Argument array: no shell parses the base ref.
        ['git', 'diff', '--no-color', '--no-ext-diff', '--src-prefix=a/', '--dst-prefix=b/', '-U0', $base . '...HEAD', '--', 'Classes/'],
        [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes,
    );
    if (!is_resource($process)) {
        fail('Could not run git diff.');
    }

    $stdout = (string) stream_get_contents($pipes[1]);
    $stderr = (string) stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    if (proc_close($process) !== 0) {
        fail(sprintf("git diff %s...HEAD failed:\n%s", $base, trim($stderr)));
    }

    return $stdout;
}

$base       = getenv('COVERAGE_DIFF_BASE');
$base       = is_string($base) && $base !== '' ? $base : 'origin/main';
$cloverFile = '.Build/logs/clover-unit.xml';
$diffFile   = null;

foreach (array_slice($argv, 1) as $argument) {
    if (str_starts_with($argument, '--clover=')) {
        $cloverFile = substr($argument, 9);
    } elseif (str_starts_with($argument, '--diff=')) {
        $diffFile = substr($argument, 7);
    } elseif (!str_starts_with($argument, '-') && $argument !== '') {
        $base = $argument;
    } else {
        fail('Unknown option ' . $argument . '. Usage: check-unit-coverage-diff.php [<base>] [--clover=<file>] [--diff=<file>]');
    }
}

// A base starting with "-" would reach git as an option (for example --output=<file>).
if (str_starts_with($base, '-')) {
    fail('Base ref ' . $base . ' must not start with "-".');
}

if ($diffFile !== null) {
    $diff = @file_get_contents($diffFile);
    if ($diff === false) {
        fail('Cannot read diff file ' . $diffFile . '.');
    }
} else {
    $diff = gitDiff($base);
}

// Only PHP files can hold statements; Classes/ also holds e.g. AGENTS.md.
$added = array_filter(
    parseAddedLines($diff),
    static fn (string $path): bool => str_ends_with($path, '.php'),
    ARRAY_FILTER_USE_KEY,
);
if ($added === []) {
    echo "No added or changed lines in Classes/.\n";
    exit(0);
}

if (!is_file($cloverFile)) {
    fail('Clover report ' . $cloverFile . ' not found. Run composer ci:coverage:unit first.');
}

$clover = new DOMDocument();
if (!@$clover->load($cloverFile, LIBXML_NONET)) {
    fail('Clover report ' . $cloverFile . ' is not valid XML.');
}

$xpath     = new DOMXPath($clover);
$checked   = 0;
$uncovered = [];
$found     = [];
$files     = $xpath->query('//file[@name]');
foreach ($files === false ? [] : $files as $fileNode) {
    if (!$fileNode instanceof DOMElement) {
        continue;
    }

    // Clover holds absolute paths; the diff holds paths relative to the repository root.
    $name = str_replace('\\', '/', $fileNode->getAttribute('name'));
    foreach ($added as $path => $lines) {
        if ($name !== $path && !str_ends_with($name, '/' . $path)) {
            continue;
        }

        $found[$path] = true;
        $statements   = $xpath->query('line[@type="stmt"]', $fileNode);
        foreach ($statements === false ? [] : $statements as $lineNode) {
            if (!$lineNode instanceof DOMElement) {
                continue;
            }

            $number = (int) $lineNode->getAttribute('num');
            if (!isset($lines[$number])) {
                continue;
            }

            ++$checked;
            if ($lineNode->getAttribute('count') === '0') {
                $uncovered[] = sprintf('%s:%d:%s', $path, $number, $lines[$number]);
            }
        }
    }
}

foreach (array_keys(array_diff_key($added, $found)) as $path) {
    fwrite(STDERR, sprintf("Warning: %s is not in %s; regenerate it with composer ci:coverage:unit.\n", $path, $cloverFile));
}

if ($uncovered === []) {
    printf("All %d changed statement line(s) in Classes/ are reached by unit tests.\n", $checked);
    exit(0);
}

printf("%d of %d changed statement line(s) in Classes/ are not reached by any unit test:\n\n", count($uncovered), $checked);
echo implode("\n", $uncovered), "\n";
exit(1);
