/*
 * Copyright (c) 2027 Lufox Digital GmbH
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

const { resolve } = require('node:path');

module.exports = process.env.BLOOD_BROWSER_BIN || resolve(
  __dirname, 'node_modules/@context-dot-dev',
  `blood-browser-${process.platform}-${process.arch}`, 'bin',
  process.platform === 'win32' ? 'blood-browser.exe' : 'blood-browser',
);
