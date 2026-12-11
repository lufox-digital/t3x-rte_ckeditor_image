<?php

/*
 * Copyright (c) 2025-2026 Lufox Digital GmbH
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

declare(strict_types=1);

namespace Netresearch\RteCKEditorImage\Service;

use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Http\NormalizedParams;
use TYPO3\CMS\Core\Site\Entity\Site;

/**
 * Makes the URLs of rendered images and links absolute, for output that is
 * read outside the website, such as e-mail.
 *
 * Enabled per parseFunc with `forceAbsoluteUrl = 1` inside the preUserFunc
 * of `tags.img` and of `externalBlocks.figure.stdWrap`.
 *
 * A URL with a scheme (`https:`, `mailto:`), a protocol-relative URL and a
 * fragment or query of the current page stay as they are. A path gets the
 * scheme, host and port of the site base, which typolink's forceAbsoluteUrl
 * uses for page links too; without a site base with a host, those of the
 * request (normalized params). A path without leading slash also gets the
 * path of the TYPO3 installation (site path of the normalized params). Without
 * a host the URL is returned unchanged.
 *
 * Pure function without I/O or state, like SecurityRelComputer.
 *
 * @see https://github.com/lufox-digital/t3x-rte_ckeditor_image/issues/1008
 *
 * @internal
 */
final class AbsoluteUrl
{
    /**
     * Whether the TypoScript configuration of a user function asks for absolute URLs.
     *
     * @param array<string, mixed> $conf TypoScript configuration passed to the preUserFunc
     */
    public static function isRequested(array $conf): bool
    {
        return (bool) ($conf['forceAbsoluteUrl'] ?? false);
    }

    /**
     * Prefix a path with scheme and host of the current request or site.
     */
    public static function make(string $url, ServerRequestInterface $request): string
    {
        $url = trim($url);

        if (
            $url === ''
            || str_starts_with($url, '//')
            || str_starts_with($url, '#')
            || str_starts_with($url, '?')
            || preg_match('/^[a-z][a-z0-9+.\-]*:/i', $url) === 1
        ) {
            return $url;
        }

        $normalizedParams = $request->getAttribute('normalizedParams');
        $normalizedParams = $normalizedParams instanceof NormalizedParams ? $normalizedParams : null;

        // The site base first, as typolink's forceAbsoluteUrl uses it for page
        // links: images and links of one text then share one host, also when
        // the text is rendered in a request to another host (#1008 review).
        $origin = self::siteOrigin($request);

        if ($origin === '' && $normalizedParams instanceof NormalizedParams) {
            $origin = $normalizedParams->getRequestHost();
        }

        if ($origin === '') {
            return $url;
        }

        if (str_starts_with($url, '/')) {
            return $origin . $url;
        }

        // A path without leading slash is relative to the TYPO3 installation
        return $origin . ($normalizedParams instanceof NormalizedParams ? $normalizedParams->getSitePath() : '/') . $url;
    }

    /**
     * Scheme, host and port of the site base, or '' if the base has no host.
     */
    private static function siteOrigin(ServerRequestInterface $request): string
    {
        $site = $request->getAttribute('site');

        if (!$site instanceof Site) {
            return '';
        }

        $base = $site->getBase();
        $host = $base->getHost();

        if ($host === '') {
            return '';
        }

        $scheme = $base->getScheme() !== '' ? $base->getScheme() : 'https';
        $port   = $base->getPort();

        return $scheme . '://' . $host . ($port !== null ? ':' . $port : '');
    }
}
