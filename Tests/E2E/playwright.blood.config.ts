/*
 * Copyright (c) 2027 Lufox Digital GmbH
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

import { defineConfig, devices } from '@playwright/test';
import base from './playwright.chromium.config';

const executablePath = require('./blood-executable.cjs');

export default defineConfig({
  ...base,
  retries: 0,
  projects: [
    {
      name: 'blood-frontend',
      // Opt in whole frontend specs only. Never run the backend login setup.
      testMatch: [
        'alignment-no-caption',
        'click-to-enlarge',
        'error-handling',
        'figure-resize-width',
        'image-styles',
        'inline-image-patterns',
        'inline-images',
        'link-default-attributes',
        'linked-image-ckeditor',
        'regression-790-allowTags',
        'rendering-template-matrix',
        't3-link-resolution',
        'table-image-rendering',
      ].map(name => `**/${name}.spec.ts`),
      use: { ...devices['Desktop Chrome'], launchOptions: { executablePath } },
    },
  ],
});
