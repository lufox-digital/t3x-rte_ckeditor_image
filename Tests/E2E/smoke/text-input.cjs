/*
 * Copyright (c) 2027 Lufox Digital GmbH
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

const assert = require('node:assert/strict');
const { test } = require('node:test');
const { chromium } = require('rustwright');
const executablePath = require('../blood-executable.cjs');

// Skyvern-AI/rustwright#404: keep the deprecated editing command isolated
// to this probe. It does not reproduce key events or guarantee beforeinput.
test('Blood replaces selected text in a same-origin frame and commits on blur', async () => {
  const browser = await chromium.launch({ executablePath, headless: true });
  try {
    const page = await browser.newPage();
    const html = '<iframe srcdoc="<input type=text value=old>"></iframe>';
    await page.goto('data:text/html,' + encodeURIComponent(html), { waitUntil: 'load' });
    const text = 'Bild mit Untertitel';
    const result = await page.evaluate(value => {
      const doc = document.querySelector('iframe').contentDocument;
      const field = doc.querySelector('input');
      const events = [];
      for (const type of ['input', 'change']) {
        field.addEventListener(type, event => events.push([type, event.isTrusted, field.value]));
      }
      field.focus();
      field.select();
      const edited = doc.execCommand('insertText', false, value);
      field.blur();
      return { edited, value: field.value, events };
    }, text);

    assert.equal(result.edited, true);
    assert.equal(result.value, text);
    assert.deepEqual(result.events, [['input', true, text], ['change', true, text]]);
  } finally {
    await browser.close();
  }
});
