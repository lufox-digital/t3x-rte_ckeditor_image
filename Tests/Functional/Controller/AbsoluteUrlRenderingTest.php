<?php

/*
 * Copyright (c) 2025-2026 Lufox Digital GmbH
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

declare(strict_types=1);

namespace Netresearch\RteCKEditorImage\Tests\Functional\Controller;

use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\EventDispatcher\NoopEventDispatcher;
use TYPO3\CMS\Core\Http\NormalizedParams;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\TypoScript\AST\AstBuilder;
use TYPO3\CMS\Core\TypoScript\TypoScriptStringFactory;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Renders RTE images through lib.parseFunc_RTE with forceAbsoluteUrl set in
 * the preUserFunc of tags.img and externalBlocks.figure, as an e-mail copy
 * of lib.parseFunc_RTE does.
 *
 * @see https://github.com/lufox-digital/t3x-rte_ckeditor_image/issues/1008
 */
final class AbsoluteUrlRenderingTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = [
        'typo3conf/ext/rte_ckeditor_image',
    ];

    protected array $coreExtensionsToLoad = [
        'typo3/cms-rte-ckeditor',
    ];

    private const IMAGE = '<img src="/fileadmin/test.jpg" data-htmlarea-file-uid="1" width="250" height="250" alt="Test">';

    private ServerRequestInterface $request;

    protected function setUp(): void
    {
        parent::setUp();

        $this->importCSVDataSet(__DIR__ . '/Fixtures/pages.csv');
        $this->importCSVDataSet(__DIR__ . '/Fixtures/sys_file_storage.csv');
        $this->importCSVDataSet(__DIR__ . '/Fixtures/sys_file.csv');

        // typoLink_URL() finds the site through SiteFinder, which reads the file
        $siteDir = Environment::getConfigPath() . '/sites/test';
        GeneralUtility::mkdir_deep($siteDir);
        file_put_contents(
            $siteDir . '/config.yaml',
            "rootPageId: 1\nbase: 'http://localhost/'\nlanguages:\n  -\n    languageId: 0\n    title: English\n    locale: en_US.UTF-8\n    base: '/'\n",
        );

        $site = new Site('test', 1, [
            'base'      => 'http://localhost/',
            'languages' => [
                [
                    'languageId' => 0,
                    'title'      => 'English',
                    'locale'     => 'en_US.UTF-8',
                    'base'       => '/',
                ],
            ],
        ]);

        $serverParams = [
            'HTTP_HOST'       => 'localhost',
            'SERVER_PORT'     => '80',
            'REQUEST_URI'     => '/',
            'SCRIPT_NAME'     => '/index.php',
            'SCRIPT_FILENAME' => '/var/www/html/public/index.php',
        ];

        $this->request = (new ServerRequest('http://localhost/', 'GET', null, [], $serverParams))
            ->withAttribute('site', $site)
            ->withAttribute('language', $site->getDefaultLanguage())
            ->withAttribute('normalizedParams', new NormalizedParams(
                $serverParams,
                ['reverseProxyIP' => '', 'reverseProxyHeaderMultiValue' => 'none'],
                '/var/www/html/public/index.php',
                '/var/www/html/public/',
            ));
    }

    private const ABSOLUTE_URLS = "lib.parseFunc_RTE.tags.img.preUserFunc.forceAbsoluteUrl = 1\n"
        . "lib.parseFunc_RTE.externalBlocks.figure.stdWrap.preUserFunc.forceAbsoluteUrl = 1\n";

    #[Test]
    public function inlineImageGetsAbsoluteSrc(): void
    {
        $html = '<p>Text ' . self::IMAGE . '</p>';

        self::assertStringContainsString('src="fileadmin/test-image.jpg"', $this->render($html, ''));
        self::assertStringContainsString('src="http://localhost/fileadmin/test-image.jpg"', $this->render($html, self::ABSOLUTE_URLS));
    }

    #[Test]
    public function captionedFigureGetsAbsoluteSrc(): void
    {
        $html = '<figure class="image">' . self::IMAGE . '<figcaption>Caption</figcaption></figure>';

        self::assertStringContainsString('src="fileadmin/test-image.jpg"', $this->render($html, ''));
        self::assertStringContainsString('src="http://localhost/fileadmin/test-image.jpg"', $this->render($html, self::ABSOLUTE_URLS));
    }

    #[Test]
    public function linkedFigureGetsAbsolutePageLink(): void
    {
        $html = '<figure class="image"><a href="t3://page?uid=1">' . self::IMAGE . '</a></figure>';

        self::assertStringContainsString('href="/"', $this->render($html, ''));

        $result = $this->render($html, self::ABSOLUTE_URLS);

        self::assertStringContainsString('href="http://localhost/"', $result, 'Result: ' . $result);
        self::assertStringContainsString('src="http://localhost/fileadmin/test-image.jpg"', $result, 'Result: ' . $result);
    }

    #[Test]
    public function linkedFigureGetsAbsoluteRelativeLink(): void
    {
        $result = $this->render('<figure class="image"><a href="/imprint">' . self::IMAGE . '</a></figure>', self::ABSOLUTE_URLS);

        self::assertStringContainsString('href="http://localhost/imprint"', $result, 'Result: ' . $result);
    }

    #[Test]
    public function linkedFigureKeepsExternalLink(): void
    {
        $result = $this->render('<figure class="image"><a href="https://example.org/a">' . self::IMAGE . '</a></figure>', self::ABSOLUTE_URLS);

        self::assertStringContainsString('href="https://example.org/a"', $result, 'Result: ' . $result);
    }

    #[Test]
    public function captionLinksGetAbsoluteUrls(): void
    {
        $html = '<figure class="image">' . self::IMAGE
            . '<figcaption><a href="t3://page?uid=1">home</a> <a href="/imprint">imprint</a> <a href="mailto:a@example.com">mail</a></figcaption></figure>';

        $result = $this->render($html, self::ABSOLUTE_URLS);

        self::assertStringContainsString('<a href="http://localhost/">home</a>', $result, 'Result: ' . $result);
        self::assertStringContainsString('<a href="http://localhost/imprint">imprint</a>', $result, 'Result: ' . $result);
        self::assertStringContainsString('<a href="mailto:a@example.com">mail</a>', $result, 'Result: ' . $result);
    }

    #[Test]
    public function zoomPopupLinkGetsAbsoluteUrl(): void
    {
        $html = '<p><img src="/fileadmin/test.jpg" data-htmlarea-file-uid="1" data-htmlarea-zoom="true" width="250" height="250" alt="Test"></p>';

        self::assertStringContainsString('href="fileadmin/test-image.jpg"', $this->render($html, ''));

        $result = $this->render($html, self::ABSOLUTE_URLS);

        self::assertStringContainsString('href="http://localhost/fileadmin/test-image.jpg"', $result, 'Result: ' . $result);
    }

    #[Test]
    public function optionOnTheFigureLeavesInlineImagesAlone(): void
    {
        $result = $this->render(
            '<p>Text ' . self::IMAGE . '</p>',
            "lib.parseFunc_RTE.externalBlocks.figure.stdWrap.preUserFunc.forceAbsoluteUrl = 1\n",
        );

        self::assertStringContainsString('src="fileadmin/test-image.jpg"', $result, 'Result: ' . $result);
    }

    private function render(string $html, string $additionalSetup): string
    {
        $confVars = $GLOBALS['TYPO3_CONF_VARS'] ?? null;
        self::assertIsArray($confVars);
        $frontendConf = $confVars['FE'] ?? null;
        self::assertIsArray($frontendConf);
        $defaultSetup = $frontendConf['defaultTypoScript_setup'] ?? null;
        self::assertIsString($defaultSetup, 'EXT:frontend default TypoScript (lib.parseFunc_RTE) must be registered');
        $extensionSetup = file_get_contents(__DIR__ . '/../../../Configuration/TypoScript/ImageRendering/setup.typoscript');
        self::assertIsString($extensionSetup);

        $typoScript = $this->get(TypoScriptStringFactory::class)
            ->parseFromString($defaultSetup . "\n" . $extensionSetup . "\n" . $additionalSetup, new AstBuilder(new NoopEventDispatcher()))
            ->toArray();

        $lib = $typoScript['lib.'] ?? null;
        self::assertIsArray($lib);
        $parseFuncRte = $lib['parseFunc_RTE.'] ?? null;
        self::assertIsArray($parseFuncRte, 'lib.parseFunc_RTE must be defined');

        /** @var ContentObjectRenderer $cObj */
        $cObj = $this->get(ContentObjectRenderer::class);
        $cObj->setRequest($this->request);

        return $cObj->parseFunc($html, $parseFuncRte);
    }
}
