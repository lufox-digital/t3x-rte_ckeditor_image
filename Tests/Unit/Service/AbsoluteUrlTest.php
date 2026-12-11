<?php

/*
 * Copyright (c) 2025-2026 Lufox Digital GmbH
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

declare(strict_types=1);

namespace Netresearch\RteCKEditorImage\Tests\Unit\Service;

use Netresearch\RteCKEditorImage\Service\AbsoluteUrl;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Http\NormalizedParams;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

/**
 * @see https://github.com/lufox-digital/t3x-rte_ckeditor_image/issues/1008
 */
#[CoversClass(AbsoluteUrl::class)]
final class AbsoluteUrlTest extends UnitTestCase
{
    private function requestWithNormalizedParams(string $uri, string $scriptName = '/index.php'): ServerRequest
    {
        $parts      = parse_url($uri);
        $serverVars = [
            'HTTP_HOST'       => ($parts['host'] ?? '') . (isset($parts['port']) ? ':' . $parts['port'] : ''),
            'HTTPS'           => ($parts['scheme'] ?? '') === 'https' ? 'on' : 'off',
            'SERVER_PORT'     => (string) ($parts['port'] ?? (($parts['scheme'] ?? '') === 'https' ? 443 : 80)),
            'REQUEST_URI'     => $parts['path'] ?? '/',
            'SCRIPT_NAME'     => $scriptName,
            'SCRIPT_FILENAME' => '/var/www/html/public' . $scriptName,
        ];

        $request = new ServerRequest($uri, 'GET', null, [], $serverVars);

        $documentRoot = '/var/www/html/public';

        return $request->withAttribute(
            'normalizedParams',
            new NormalizedParams(
                $serverVars,
                ['reverseProxyIP' => '', 'reverseProxyHeaderMultiValue' => 'none'],
                $documentRoot . $scriptName,
                rtrim($documentRoot . dirname($scriptName), '/') . '/',
            ),
        );
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function urlProvider(): array
    {
        return [
            'path from root'     => ['/fileadmin/_processed_/a.jpg', 'https://www.example.com/fileadmin/_processed_/a.jpg'],
            'path without slash' => ['fileadmin/a.jpg', 'https://www.example.com/fileadmin/a.jpg'],
            'resolved page link' => ['/some-page/', 'https://www.example.com/some-page/'],
            'surrounding spaces' => ['  /a.jpg ', 'https://www.example.com/a.jpg'],
            'absolute http'      => ['http://cdn.example.org/a.jpg', 'http://cdn.example.org/a.jpg'],
            'absolute https'     => ['https://cdn.example.org/a.jpg', 'https://cdn.example.org/a.jpg'],
            'protocol relative'  => ['//cdn.example.org/a.jpg', '//cdn.example.org/a.jpg'],
            'mailto'             => ['mailto:a@example.com', 'mailto:a@example.com'],
            'tel'                => ['tel:+49123', 'tel:+49123'],
            'fragment'           => ['#top', '#top'],
            'query'              => ['?page=2', '?page=2'],
            'empty'              => ['', ''],
        ];
    }

    #[Test]
    #[DataProvider('urlProvider')]
    public function makesPathsAbsoluteWithTheRequestHost(string $url, string $expected): void
    {
        self::assertSame($expected, AbsoluteUrl::make($url, $this->requestWithNormalizedParams('https://www.example.com/en/page/')));
    }

    #[Test]
    public function pathWithoutSlashIsRelativeToTheInstallationPath(): void
    {
        $request = $this->requestWithNormalizedParams('https://www.example.com/sub/en/page/', '/sub/index.php');

        self::assertSame('https://www.example.com/sub/fileadmin/a.jpg', AbsoluteUrl::make('fileadmin/a.jpg', $request));
        self::assertSame('https://www.example.com/sub/fileadmin/a.jpg', AbsoluteUrl::make('/sub/fileadmin/a.jpg', $request));
    }

    #[Test]
    public function keepsThePortOfTheRequest(): void
    {
        self::assertSame(
            'http://localhost:8080/fileadmin/a.jpg',
            AbsoluteUrl::make('/fileadmin/a.jpg', $this->requestWithNormalizedParams('http://localhost:8080/')),
        );
    }

    #[Test]
    public function prefersTheSiteBaseOverTheRequestHost(): void
    {
        $request = $this->requestWithNormalizedParams('https://cms.example.com/sub/typo3/', '/sub/index.php')
            ->withAttribute('site', new Site('test', 1, ['base' => 'https://www.example.com/en/']));

        self::assertSame('https://www.example.com/fileadmin/a.jpg', AbsoluteUrl::make('/fileadmin/a.jpg', $request));
        self::assertSame('https://www.example.com/sub/fileadmin/a.jpg', AbsoluteUrl::make('fileadmin/a.jpg', $request));
    }

    #[Test]
    public function usesTheSiteBaseWithoutNormalizedParams(): void
    {
        $request = (new ServerRequest('https://www.example.com/'))
            ->withAttribute('site', new Site('test', 1, ['base' => 'https://shop.example.com:8443/de/']));

        self::assertSame('https://shop.example.com:8443/fileadmin/a.jpg', AbsoluteUrl::make('/fileadmin/a.jpg', $request));
        self::assertSame('https://shop.example.com:8443/fileadmin/a.jpg', AbsoluteUrl::make('fileadmin/a.jpg', $request));
    }

    #[Test]
    public function leavesThePathAloneWithoutRequestHostAndSiteHost(): void
    {
        self::assertSame('/fileadmin/a.jpg', AbsoluteUrl::make('/fileadmin/a.jpg', new ServerRequest('/')));

        $request = (new ServerRequest('/'))->withAttribute('site', new Site('test', 1, ['base' => '/']));

        self::assertSame('/fileadmin/a.jpg', AbsoluteUrl::make('/fileadmin/a.jpg', $request));
    }

    /**
     * @return array<string, array{array<string, mixed>, bool}>
     */
    public static function confProvider(): array
    {
        return [
            'not set'      => [[], false],
            'string 1'     => [['forceAbsoluteUrl' => '1'], true],
            'integer 1'    => [['forceAbsoluteUrl' => 1], true],
            'string 0'     => [['forceAbsoluteUrl' => '0'], false],
            'empty string' => [['forceAbsoluteUrl' => ''], false],
        ];
    }

    /**
     * @param array<string, mixed> $conf
     */
    #[Test]
    #[DataProvider('confProvider')]
    public function readsTheTypoScriptOption(array $conf, bool $expected): void
    {
        self::assertSame($expected, AbsoluteUrl::isRequested($conf));
    }
}
