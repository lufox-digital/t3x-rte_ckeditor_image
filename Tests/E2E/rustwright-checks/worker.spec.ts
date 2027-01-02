/*
 * Copyright (c) 2027 Lufox Digital GmbH
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

import { createServer } from 'node:http';
import { test, expect } from '../tests/helpers/frontend';

const requests: string[] = [];
const server = createServer((req, res) => {
  if (req.url === '/verify') {
    res.end(req.headers.cookie || '');
    return;
  }
  if (req.url === '/') requests.push(req.headers.cookie || '');
  res.setHeader('Content-Type', 'text/html');
  if (req.url === '/' && requests.length === 1) {
    res.setHeader('Set-Cookie', 'probe=old; HttpOnly; Secure; SameSite=Strict; Path=/');
  }
  res.setHeader('Cache-Control', 'public, max-age=3600');
  res.end('<p>Worker isolation</p>');
});
let origin: string;
let firstStart: number;

test.describe.configure({ mode: 'serial' });
test.beforeAll(async () => {
  await new Promise<void>(resolve => server.listen(0, '127.0.0.1', resolve));
  const address = server.address();
  if (!address || typeof address === 'string') throw new Error('Expected HTTP server');
  origin = 'http://127.0.0.1:' + address.port;
});
test.use({ baseURL: async ({}, use) => use(origin) });
test.afterAll(() => server.close());

test('seed state in the first tab', async ({ frontend: page, rustwrightWorker }) => {
  if (!rustwrightWorker) throw new Error('Expected worker browser');
  firstStart = rustwrightWorker.starts;
  await page.goto('/');
  // A clean second request proves isolation only if Blood accepted the first cookie.
  expect(await page.evaluate(async () => (await fetch('/verify')).text())).toBe('probe=old');
  expect(await page.evaluate(async () => {
    document.cookie = 'marker=old; Secure; SameSite=Strict';
    localStorage.setItem('marker', 'old');
    sessionStorage.setItem('marker', 'old');
    await caches.open('marker');
    return [document.cookie, localStorage.marker, sessionStorage.marker, await caches.keys()];
  })).toEqual(['marker=old', 'old', 'old', ['marker']]);
});

test('same process, fresh request and clean storage', async ({ frontend: page, rustwrightWorker }) => {
  expect(rustwrightWorker?.starts).toBe(firstStart);
  await page.goto('/');
  expect(requests).toEqual(['', '']);
  expect(await page.evaluate(async () => [
    document.cookie, localStorage.length, sessionStorage.length, await caches.keys(),
  ])).toEqual(['', 0, 0, []]);
  await page.evaluate(async () => {
    await new Promise<void>((resolve, reject) => {
      const db = indexedDB.open('marker');
      db.onsuccess = () => { db.result.close(); resolve(); };
      db.onerror = () => reject(db.error);
    });
  });
  expect(await page.evaluate(async () => (await indexedDB.databases()).length)).toBe(1);
});

test('restart after IndexedDB use', async ({ frontend: page, rustwrightWorker }) => {
  expect(rustwrightWorker?.starts).toBe(firstStart + 1);
  await page.goto('/');
  expect(await page.evaluate(() => indexedDB.databases())).toEqual([]);
});
