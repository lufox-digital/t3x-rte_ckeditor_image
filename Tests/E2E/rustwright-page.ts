/*
 * Copyright (c) 2027 Lufox Digital GmbH
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

import type { WorkerBrowser } from './rustwright-worker';
import type { Page, PlaywrightTestOptions, TestInfo } from '@playwright/test';
import { setTimeout as sleep } from 'node:timers/promises';
import { FrontendLocator } from './tests/helpers/frontend-locator';

const { chromium } = require('rustwright');
const CDP = require('chrome-remote-interface');
const executablePath = require('./blood-executable.cjs');

export async function rustwrightPage(
  { baseURL, viewport, ignoreHTTPSErrors, rustwrightWorker }: PlaywrightTestOptions & { rustwrightWorker?: WorkerBrowser },
  use: (page: Page) => Promise<void>,
  info: TestInfo,
) {
  if (!baseURL || !viewport) throw new Error('The frontend tests require baseURL and viewport');
  const { width, height } = viewport;
  const args = [`--window-size=${width},${height}`];
  if (ignoreHTTPSErrors) args.push('--ignore-certificate-errors');
  const launch = () => chromium.launch({ executablePath, headless: true, args });
  const browser = rustwrightWorker ? await rustwrightWorker.acquire(new URL(baseURL).origin, launch) : await launch();
  let activePage;
  let closeClient: () => Promise<void> = async () => {};
  try {
    const page = activePage = await browser.newPage();
    if (rustwrightWorker) {
      await rustwrightWorker.prepare(viewport);
      info.annotations.push({ type: 'browser', description: `${info.workerIndex}/${rustwrightWorker.starts}` });
    }
    const root = new FrontendLocator(page.evaluate.bind(page));
    const frontend = {
      async goto(path: string, options?: { waitUntil?: string; timeout?: number }) {
        const response = await page.goto(new URL(path, baseURL).href, options);
        const size = await page.evaluate(() => [window.innerWidth, window.innerHeight]);
        if (size[0] !== width || size[1] !== height) {
          throw new Error(`Expected viewport ${width}x${height}, got ${size}`);
        }
        return response && { status: () => response.status };
      },
      locator: root.locator.bind(root),
      evaluate: page.evaluate.bind(page),
      content: () => page.evaluate(() => {
        const doctype = document.doctype ? new XMLSerializer().serializeToString(document.doctype) : '';
        return doctype + document.documentElement.outerHTML;
      }),
      waitForTimeout: sleep,
      // Node Rustwright lacks page.on. Subscribe to the actual tab before
      // navigating, so dialogs during parsing are observed as well.
      async on(event: string, listener: (dialog: unknown) => Promise<void>) {
        if (event !== 'dialog') throw new Error(`Unsupported event: ${event}`);
        const client = await CDP({ target: browser.wsEndpoint(), local: true });
        closeClient = () => client.close();
        const { targetInfos } = await client.Target.getTargets();
        const pages = targetInfos.filter((t: {type: string; attached: boolean}) => t.type === 'page' && t.attached);
        if (pages.length !== 1) throw new Error('Expected one attached Rustwright page');
        const { sessionId } = await client.Target.attachToTarget({ targetId: pages[0].targetId, flatten: true });
        client.on('Page.javascriptDialogOpening', ({ message }: {message: string}) => {
          void listener({
            message: () => message,
            dismiss: () => client.Page.handleJavaScriptDialog({ accept: false }, sessionId),
          });
        });
        await client.Page.enable(sessionId);
      },
    };
    await use(frontend as unknown as Page);
  } finally {
    try { await closeClient(); } finally {
      if (rustwrightWorker && activePage) await rustwrightWorker.release(activePage);
      else await browser.close();
    }
  }
}
