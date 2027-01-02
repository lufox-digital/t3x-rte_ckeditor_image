/*
 * Copyright (c) 2027 Lufox Digital GmbH
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

import base from '../playwright.rustwright-worker.config';

export default {
  ...base,
  workers: 1,
  fullyParallel: false,
  testDir: '.',
  projects: [{ ...base.projects![0], testMatch: ['**/worker.spec.ts', '**/adapter.spec.ts'] }],
};
