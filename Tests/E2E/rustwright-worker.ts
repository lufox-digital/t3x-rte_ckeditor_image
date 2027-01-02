/*
 * Copyright (c) 2027 Lufox Digital GmbH
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

import type { Browser, Page } from 'rustwright';
const CDP = require('chrome-remote-interface');

// Opt-in for the single-origin, read-only frontend specs. Rustwright Node
// contexts are aliases for one profile, so closing the tab alone leaks data.
export class WorkerBrowser {
  private browser?: Browser;
  private client?: ReturnType<typeof CDP>;
  private origin?: string;
  starts = 0;

  async acquire(origin: string, launch: () => Promise<Browser>) {
    if (this.origin !== origin) await this.close();
    if (!this.browser) {
      this.browser = await launch();
      this.starts++;
      this.origin = origin;
      this.client = await CDP({ target: this.browser.wsEndpoint(), local: true });
    }
    return this.browser;
  }

  async prepare(viewport: { width: number; height: number }) {
    const client = this.client;
    const { targetInfos } = await client.Target.getTargets();
    const pages = targetInfos.filter((t: { type: string; attached: boolean }) => t.type === 'page' && t.attached);
    if (pages.length !== 1) throw new Error('Expected one attached Rustwright page');
    const { sessionId } = await client.Target.attachToTarget({ targetId: pages[0].targetId, flatten: true });
    try {
      // Reset before the first request can send cookies or reuse a response.
      await client.Network.clearBrowserCookies(sessionId);
      await client.Network.clearBrowserCache(sessionId);
      await client.Storage.clearDataForOrigin({ origin: this.origin, storageTypes: 'all' }, sessionId);
      await client.Emulation.setDeviceMetricsOverride({ ...viewport, mobile: false, deviceScaleFactor: 1 }, sessionId);
    } finally {
      await client.Target.detachFromTarget({ sessionId });
    }
  }

  async release(page: Page) {
    // Blood 0.1.14 leaves IndexedDB behind after clearDataForOrigin.
    // Discard the process whenever cleanup cannot be verified.
    const reusable = await page.evaluate(async () => ({
      origin: location.origin,
      frames: window.frames.length,
      databases: (await indexedDB.databases()).length,
      registrations: (await navigator.serviceWorker?.getRegistrations())?.length ?? 0,
    })).catch(() => null);
    await page.close();
    const { targetInfos } = await this.client.Target.getTargets();
    if (!reusable || reusable.origin !== this.origin || reusable.frames ||
        reusable.databases || reusable.registrations ||
        targetInfos.some((t: {type: string; url: string}) => t.type === 'page' && t.url !== 'about:blank')) {
      await this.close();
    }
  }

  async close() {
    try { await this.client?.close(); } finally {
      await this.browser?.close();
      this.client = undefined;
      this.browser = undefined;
    }
  }
}

export async function perWorker({}, use: (worker: WorkerBrowser) => Promise<void>) {
  const worker = new WorkerBrowser();
  try { await use(worker); } finally { await worker.close(); }
}
