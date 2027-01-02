/*
 * Copyright (c) 2027 Lufox Digital GmbH
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

const assert = require('node:assert/strict');
const { chromium } = require('rustwright');
const executablePath = require('../blood-executable.cjs');

async function smoke() {
  assert.ok(process.env.BASE_URL, 'Set BASE_URL to the seeded TYPO3 site');
  const url = new URL('/', process.env.BASE_URL);
  const browser = await chromium.launch({ executablePath, headless: true });
  try {
    const page = await browser.newPage();
    await page.goto(url.href, { waitUntil: 'load', timeout: 15000 });
    const result = await page.evaluate(() => {
      const image = alt => {
        const node = document.querySelector(`img[alt="${alt}"]`);
        if (!node) throw new Error(`Missing image: ${alt}`);
        return node;
      };
      const alignments = ['Left', 'Center', 'Right'].map(side => {
        const cls = `image-${side.toLowerCase()}`;
        const plain = image(`Align ${side} No Caption`);
        const captioned = image(`Align ${side} With Caption`);
        const figure = captioned.closest('figure');
        return {
          side,
          aligned: plain.classList.contains(cls),
          wrapped: !!plain.closest('figure'),
          figureAligned: figure?.classList.contains(cls),
          imageAligned: captioned.classList.contains(cls),
          caption: figure?.querySelector('figcaption')?.textContent.trim(),
        };
      });
      const templates = ['Standalone', 'WithCaption', 'Link', 'LinkWithCaption', 'Popup', 'PopupWithCaption'].map(name => {
        const img = image(`Template ${name}`);
        const figure = img.closest('figure');
        const link = img.closest('a');
        return {
          name, wrapped: !!figure, linked: !!link,
          src: img.getAttribute('src'),
          caption: figure?.querySelector('figcaption')?.textContent.trim() ?? null,
          href: link?.href,
          popup: link?.getAttribute('data-popup') ?? null,
          rel: link?.rel,
        };
      });
      const zoom = document.querySelector('table img[alt="Table Image Zoom"]');
      const linked = document.querySelector('table img[alt="Table Image Linked"]');
      return {
        alignments, templates,
        src: zoom?.getAttribute('src'),
        zoomLink: !!zoom?.closest('a[href]'),
        target: linked?.closest('a')?.href,
      };
    });

    assert.equal(result.alignments.length, 3);
    for (const item of result.alignments) {
      const cls = `image-${item.side.toLowerCase()}`;
      assert.equal(item.aligned, true, `Missing ${cls} on the uncaptioned image`);
      assert.equal(item.wrapped, false, `Unexpected figure for ${cls}`);
      assert.equal(item.figureAligned, true, `Missing ${cls} on the figure`);
      assert.equal(item.imageAligned, false, `Unexpected ${cls} on the captioned image`);
      assert.equal(item.caption, `${item.side} caption`);
    }

    const captions = {
      WithCaption: 'Template caption text',
      LinkWithCaption: 'Linked caption text',
      PopupWithCaption: 'Popup caption text',
    };
    assert.equal(result.templates.length, 6);
    for (const item of result.templates) {
      const { name } = item;
      const popup = name.startsWith('Popup');
      const linked = name.startsWith('Link');
      assert.equal(item.wrapped, name.endsWith('WithCaption'), `${name} figure`);
      assert.equal(item.caption, captions[name] ?? null, `${name} caption`);
      assert.equal(item.linked, linked || popup, `${name} link`);
      assert.equal(item.popup, popup ? 'true' : null, `${name} popup`);
      if (popup) assert.match(item.rel, /lightbox/, `${name} lightbox`);
      if (linked) assert.equal(new URL(item.href).hostname, 'example.com', `${name} target`);
      if (name === 'Standalone') assert.match(item.src, /fileadmin|_processed_/);
    }
    assert.match(result.src, /fileadmin|_processed_/, 'Missing processed table image');
    assert.equal(result.zoomLink, true, 'Missing zoom link in table');
    assert.match(result.target, /^https?:\/\/(www\.)?typo3\.org(\/|$)/, 'Wrong table image link');
  } finally {
    await browser.close();
  }
}

module.exports = smoke;
if (require.main === module) {
  smoke().then(() => console.log('Rustwright + Blood frontend smoke passed')).catch(error => {
    console.error(error);
    process.exitCode = 1;
  });
}
