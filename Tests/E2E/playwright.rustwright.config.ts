/*
 * Copyright (c) 2027 Lufox Digital GmbH
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

import { defineConfig, devices } from '@playwright/test';
import blood from './playwright.blood.config';
import { rustwrightPage } from './rustwright-page';

export default defineConfig<{ frontend: typeof rustwrightPage }>({
  ...blood,
  projects: [{
    name: 'rustwright-blood',
    testMatch: blood.projects![0].testMatch,
    use: { ...devices['Desktop Chrome'], frontend: rustwrightPage },
  }],
});
