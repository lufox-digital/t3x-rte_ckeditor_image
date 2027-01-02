/*
 * Copyright (c) 2027 Lufox Digital GmbH
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

import { test, expect, expectElement } from '../tests/helpers/frontend';

test('strict locators reject ambiguity, hidden elements and incorrect attributes', async ({ frontend: page }) => {
  const html = '<figure><div class="pic">ok</div></figure><div hidden>none</div>';
  await page.goto('data:text/html,' + encodeURIComponent(html));
  const items = page.locator('div');
  await expectElement(items.first()).toBeVisible();
  await expectElement(items.first()).toHaveAttribute('class', /pic/);
  expect(await items.first().locator('xpath=ancestor::figure').count()).toBe(1);
  expect(await items.first().locator('..').evaluate(el => el.tagName)).toBe('FIGURE');
  await expect(items.textContent()).rejects.toThrow(/Expected one element/);
  await expect(expectElement(items.nth(1)).toBeVisible()).rejects.toThrow(/false/);
  await expect(expectElement(items.first()).toHaveAttribute('class', 'incorrect')).rejects.toThrow(/incorrect/);
});

test('the dialog listener observes a dialog during navigation', async ({ frontend: page }) => {
  const messages: string[] = [];
  await page.on('dialog', async dialog => {
    messages.push(dialog.message());
    await dialog.dismiss();
  });
  const html = '<script>alert("smoke")</script>';
  await page.goto('data:text/html,' + encodeURIComponent(html), { waitUntil: 'networkidle' });
  expect(messages).toEqual(['smoke']);
});
