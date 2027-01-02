/*
 * Copyright (c) 2027 Lufox Digital GmbH
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

type Step = { selector: string; hasText?: string } | number;
type Evaluate = (source: string, arg: unknown) => Promise<unknown>;

// Runs in the page. Keep selectors and arguments separate from executable code.
function select(steps: Step[]): Element[] {
  let roots: (Document | Element)[] = [document];
  for (const step of steps) {
    if (typeof step === 'number') {
      roots = roots.slice(step, step + 1);
      continue;
    }
    const matches = new Set<Element>();
    for (const root of roots) {
      const { selector } = step;
      if (selector === '..' || selector.startsWith('xpath=')) {
        const path = selector === '..' ? '..' : selector.slice(6);
        const nodes = document.evaluate(path, root, null, XPathResult.ORDERED_NODE_SNAPSHOT_TYPE, null);
        for (let i = 0; i < nodes.snapshotLength; i++) {
          const node = nodes.snapshotItem(i);
          if (node instanceof Element) matches.add(node);
        }
      } else {
        for (const node of root.querySelectorAll(selector)) {
          const text = node.textContent?.replace(/\s+/g, ' ').trim().toLowerCase();
          if (!step.hasText || text?.includes(step.hasText.toLowerCase())) matches.add(node);
        }
      }
    }
    roots = [...matches];
  }
  return roots as Element[];
}

// Only the read operations used by the seeded frontend specs are supported.
export class FrontendLocator {
  constructor(private run: Evaluate, private steps: Step[] = []) {}

  locator(selector: string, options?: { hasText: string }) {
    return new FrontendLocator(this.run, [...this.steps, { selector, ...options }]);
  }

  nth(index: number) {
    return new FrontendLocator(this.run, [...this.steps, index]);
  }

  first() { return this.nth(0); }

  count() {
    return this.run(`steps => (${select})(steps).length`, this.steps);
  }

  evaluate(fn: (el: Element, value: any) => unknown, value?: unknown) {
    // Only the two test functions are serialized here, never page data.
    return this.run(`({steps, value}) => {
      const nodes = (${select})(steps);
      if (nodes.length !== 1) throw new Error('Expected one element for ' + JSON.stringify(steps) + ', got ' + nodes.length);
      return (${fn})(nodes[0], value);
    }`, { steps: this.steps, value });
  }

  getAttribute(name: string) {
    return this.evaluate((el, attr) => el.getAttribute(attr), name);
  }

  textContent() { return this.evaluate(el => el.textContent); }
  innerHTML() { return this.evaluate(el => el.innerHTML); }

  isVisible() {
    return this.evaluate(el => {
      const rect = el.getBoundingClientRect();
      return rect.width > 0 && rect.height > 0 && getComputedStyle(el).visibility === 'visible'
        && el.checkVisibility();
    });
  }
}
