/*
 * Copyright (c) 2027 Lufox Digital GmbH
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

import base from '../playwright.rustwright.config';

export default {
  ...base,
  testDir: '.',
  projects: [{ ...base.projects![0], testMatch: '**/adapter.spec.ts' }],
};
