<?php

/*
 * Copyright (c) 2025-2026 Lufox Digital GmbH
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

declare(strict_types=1);

namespace Netresearch\RteCKEditorImage\Tests\Unit\Build;

use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

use function is_resource;

/**
 * Runs Build/Scripts/check-unit-coverage-diff.php against a fixture clover
 * file and fixture diffs.
 */
final class CheckUnitCoverageDiffScriptTest extends UnitTestCase
{
    private const SCRIPT = __DIR__ . '/../../../Build/Scripts/check-unit-coverage-diff.php';

    private const FIXTURES = __DIR__ . '/Fixtures';

    #[Test]
    public function reportsChangedStatementLinesWithZeroCountAndFails(): void
    {
        [$exitCode, $stdout, $stderr] = $this->runScript([
            '--clover=' . self::FIXTURES . '/coverage.clover.xml',
            '--diff=' . self::FIXTURES . '/changes.diff',
        ]);

        self::assertSame(1, $exitCode, $stdout);
        self::assertSame([
            'Classes/Service/Alpha.php:12:        return ++$this->count;',
            'Classes/Service/Beta.php:21:++$b;',
        ], $this->reportedLines($stdout));
        // Classes/AGENTS.md changed too, but only PHP files can hold statements.
        self::assertSame('', $stderr);
    }

    #[Test]
    public function passesWhenEveryChangedStatementLineIsCovered(): void
    {
        [$exitCode, $stdout] = $this->runScript([
            '--clover=' . self::FIXTURES . '/coverage.clover.xml',
            '--diff=' . self::FIXTURES . '/changes-covered.diff',
        ]);

        self::assertSame(0, $exitCode, $stdout);
        self::assertSame([], $this->reportedLines($stdout));
    }

    #[Test]
    public function failsWithUsageErrorWhenCloverFileIsMissing(): void
    {
        [$exitCode, , $stderr] = $this->runScript([
            '--clover=' . self::FIXTURES . '/does-not-exist.xml',
            '--diff=' . self::FIXTURES . '/changes.diff',
        ]);

        self::assertSame(2, $exitCode);
        self::assertStringContainsString('does-not-exist.xml', $stderr);
    }

    #[Test]
    public function failsWithUsageErrorWhenCloverFileIsNotValidXml(): void
    {
        [$exitCode, , $stderr] = $this->runScript([
            '--clover=' . self::FIXTURES . '/clover-broken.xml',
            '--diff=' . self::FIXTURES . '/changes.diff',
        ]);

        self::assertSame(2, $exitCode);
        self::assertStringContainsString('clover-broken.xml', $stderr);
    }

    #[Test]
    public function failsWithUsageErrorWhenGitDiffFails(): void
    {
        // The system temp directory is not a git work tree, so git diff fails;
        // that must not read as "no uncovered lines".
        [$exitCode, , $stderr] = $this->runScript(
            ['no-such-base', '--clover=' . self::FIXTURES . '/coverage.clover.xml'],
            sys_get_temp_dir(),
        );

        self::assertSame(2, $exitCode);
        self::assertStringContainsString('no-such-base', $stderr);
    }

    #[Test]
    public function refusesABaseRefThatGitWouldReadAsAnOption(): void
    {
        $output = sys_get_temp_dir() . '/check-unit-coverage-diff-' . bin2hex(random_bytes(4));

        // Run in the repository, where git diff would otherwise accept the option.
        [$exitCode, , $stderr] = $this->runScript(
            ['--clover=' . self::FIXTURES . '/coverage.clover.xml'],
            dirname(self::SCRIPT, 3),
            ['COVERAGE_DIFF_BASE' => '--output=' . $output],
        );

        self::assertSame(2, $exitCode);
        self::assertStringContainsString('must not start with "-"', $stderr);
        self::assertFileDoesNotExist($output . '...HEAD');
    }

    /**
     * @return list<string>
     */
    private function reportedLines(string $stdout): array
    {
        return array_values(array_filter(
            explode("\n", $stdout),
            static fn (string $line): bool => str_starts_with($line, 'Classes/'),
        ));
    }

    /**
     * @param list<string>               $arguments
     * @param array<string, string>|null $env       added to the inherited environment
     *
     * @return array{int, string, string}
     */
    private function runScript(array $arguments, ?string $cwd = null, ?array $env = null): array
    {
        // Argument array: no shell parses the command.
        // nosemgrep: netresearch.php.lang.security.exec-use.exec-use -- argument array without a shell; runs the script under test with fixture paths
        $process = proc_open(
            [PHP_BINARY, self::SCRIPT, ...$arguments],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            $cwd,
            $env === null ? null : [...getenv(), ...$env],
        );
        if (!is_resource($process)) {
            throw new RuntimeException('Could not start ' . self::SCRIPT, 1797115300);
        }

        $stdout = (string) stream_get_contents($pipes[1]);
        $stderr = (string) stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        return [proc_close($process), $stdout, $stderr];
    }
}
