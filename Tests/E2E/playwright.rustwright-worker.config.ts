/*
 * Copyright (c) 2027 Lufox Digital GmbH
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

import base from './playwright.rustwright.config';
import { perWorker } from './rustwright-worker';

const project = base.projects![0];
export default {
  ...base,
  projects: [{
    ...project,
    name: 'rustwright-blood-worker',
    use: { ...project.use, rustwrightWorker: perWorker },
  }],
};
