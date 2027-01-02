/*
 * Copyright (c) 2027 Lufox Digital GmbH
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

import { test as base, expect, type Locator, type Page } from '@playwright/test';
import { FrontendLocator } from './frontend-locator';

export { expect, type Page };

export const test = base.extend<{ frontend: Page }, {
  rustwrightWorker: import('../../rustwright-worker').WorkerBrowser | undefined;
}>({
  rustwrightWorker: [undefined, { scope: 'worker', option: true }],
  frontend: [async ({ page }, use) => use(page), { option: true }],
});

// Native Playwright matchers require a Playwright Locator. Keep their retries
// and strict element selection for the equivalent Rustwright DOM reads.
export function expectElement(locator: Locator, message?: string) {
  if (!(locator instanceof FrontendLocator)) return expect(locator, message);
  return {
    toBeVisible: () => expect.poll(() => locator.isVisible(), message).toBe(true),
    toHaveAttribute: (name: string, expected: string | RegExp) => {
      const actual = expect.poll(() => locator.getAttribute(name), message);
      return typeof expected === 'string' ? actual.toBe(expected) : actual.toMatch(expected);
    },
  };
}
