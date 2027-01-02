<!-- Copyright (c) 2027 Lufox Digital GmbH | SPDX-License-Identifier: AGPL-3.0-or-later -->

# Browser tests

Local runs and pull requests use Rustwright and Blood Browser with one
browser per worker. Playwright Test schedules the 13 frontend specs listed
in [playwright.blood.config.ts](playwright.blood.config.ts). Each PR runs
against TYPO3 13 with Fluid Styled Content.

The merge queue runs the full Playwright Chromium suite, including backend
login and CKEditor, on TYPO3 13 and 14 with FSC, core-only and Bootstrap.
The required GitHub check `E2E required` waits for the selected suite.
A failed matrix cell blocks the queue.

## Run locally

From the repository root, start a fresh test site with Docker.

```sh
E2E_TYPO3_VERSION=13 E2E_VARIANT=fsc ./Build/Scripts/runTests.sh -s e2e -p 8.5
```

For an existing site with the [E2E fixtures](Fixtures/seed-content.php),
install the locked packages and set the site's origin.

```sh
npm --prefix Tests/E2E ci
export BASE_URL=http://127.0.0.1:8080
npm --prefix Tests/E2E test
```

The native packages require a supported platform. Linux x86-64 needs glibc
and AVX2. To select a different native Blood executable set
`BLOOD_BROWSER_BIN` to its absolute path.

| npm script in Tests/E2E | Coverage |
| --- | --- |
| `npm test` | Frontend with Rustwright and Blood per worker |
| `npm run test:rustwright:frontend` | Frontend with a fresh Blood process per test |
| `npm run test:blood` | Frontend with Playwright and Blood |
| `npm run test:chromium` | Full suite on one site with Chromium and backend credentials |

To reproduce a single queue job locally, append
`-- --config=playwright.chromium.config.ts` to the Docker command.

## Worker isolation

Each worker opens a new tab for each test. Before navigation, it clears
browser cookies, the HTTP cache and site storage, then applies the requested
viewport. The JSON report records the worker and browser start number in
each test's `browser` annotation.

Rustwright 0.3.0 shares a profile between Node contexts. Blood 0.1.14 also
retains IndexedDB after a storage reset. The worker discards the browser
when it detects a database, a service worker registration, a frame, another
non-blank page, a different origin or an unreadable page state. This reset
is specific to these fixtures. Use `test:rustwright:frontend` for a fresh
process per test when extending coverage to other origins or persistent state.

Run the isolation and adapter checks from `Tests/E2E`. They use a loopback
HTTP server and synthetic pages. The checks verify that the next request
reaches the server without old cookies, browser storage is clean, and
IndexedDB use causes a restart.

```sh
npx playwright test -c rustwright-checks/worker.config.ts --reporter=line
```

The [page adapter](rustwright-page.ts) uses Rustwright for navigation and
DOM evaluation. It observes dialogs through the browser's CDP endpoint.
Keep new frontend specs on the shared `frontend` fixture. Use `expectElement`
for visibility and attribute checks. The Playwright projects use native
matchers. Rustwright evaluates the [selector chain](tests/helpers/frontend-locator.ts)
in the live page and polls the assertion.

## Rustwright smoke test with Blood

The smoke test loads the seeded homepage
once. It checks all three alignments, captions, six rendering templates,
table image sources, zoom links and link destinations.

For an existing test site, set `BASE_URL` to its origin. The standalone
command uses Node and Rustwright directly.

```sh
BASE_URL=http://127.0.0.1:8080 npm --prefix Tests/E2E run test:rustwright
```

For a fresh test site, use the Docker runner. Playwright Test runs the
[adapter](smoke/frontend.spec.ts) for reporting. The same [Rustwright
script](smoke/frontend.cjs) starts Blood and reads the DOM in both cases.

```sh
E2E_TYPO3_VERSION=13 E2E_VARIANT=fsc ./Build/Scripts/runTests.sh -s e2e -p 8.5 -- --config=smoke --reporter=line
```

### Optional text input probe

After npm ci, run the following from the repository root.
This test uses a synthetic same-origin iframe and needs no TYPO3 site.

```sh
npm --prefix Tests/E2E run test:rustwright:input
```

[Native fill fails with Blood](https://github.com/Skyvern-AI/rustwright/issues/404).
The probe selects the existing text, uses the frame document's deprecated
`execCommand('insertText')` and blurs the field. It checks the resulting value
and trusted `input` and `change` events in order. This workaround only covers
plain text. Keep keyboard, `beforeinput`, clipboard and CKEditor tests on Chromium.
