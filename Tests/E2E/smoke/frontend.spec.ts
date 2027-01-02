/*
 * Copyright (c) 2027 Lufox Digital GmbH
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

import { test } from '@playwright/test';

// The Docker runner invokes Playwright Test. Rustwright owns the browser.
test('Rustwright + Blood frontend smoke', async () => {
  await require('./frontend.cjs')();
});
