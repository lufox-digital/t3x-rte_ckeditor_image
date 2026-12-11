/*
 * Copyright (c) 2025-2026 Lufox Digital GmbH
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

/**
 * Styles of the style dropdown add and remove their own classes on a block
 * image and keep the other classes of the image (#968).
 */

import { describe, it, expect, beforeEach, afterEach, vi } from 'vitest';
import { ClassicEditor } from '@ckeditor/ckeditor5-editor-classic';
import { Paragraph } from '@ckeditor/ckeditor5-paragraph';
import { Link } from '@ckeditor/ckeditor5-link';
import { GeneralHtmlSupport } from '@ckeditor/ckeditor5-html-support';
import { StyleEditing } from '@ckeditor/ckeditor5-style';
import { WidgetToolbarRepository } from '@ckeditor/ckeditor5-widget';
import Typo3Image from '../../../Resources/Public/JavaScript/Plugins/typo3image.js';

let editor;
let element;

function selectImage() {
  const image = Array.from(editor.model.document.getRoot().getChildren()).find((node) => node.is('element', 'typo3image'));
  editor.model.change((writer) => writer.setSelection(image, 'on'));
  return image;
}

const classesOf = (image) => (image.getAttribute('class') ?? '').split(' ').filter(Boolean).sort();

describe('style dropdown classes on typo3image', () => {
  beforeEach(async () => {
    vi.stubGlobal('ResizeObserver', class {
      observe() {}
      unobserve() {}
      disconnect() {}
    });
    vi.stubGlobal('fetch', vi.fn(async () => ({ ok: true, json: async () => ({ lang: {} }) })));
    element = document.createElement('div');
    document.body.appendChild(element);
    editor = await ClassicEditor.create(element, {
      licenseKey: 'GPL',
      plugins: [Paragraph, Link, GeneralHtmlSupport, StyleEditing, WidgetToolbarRepository, Typo3Image],
      typo3image: { routeUrl: '/typo3/rte/wizard/selectimage?token=test' },
      style: {
        definitions: [
          { name: 'Float start', element: 'img', classes: ['float-start'] },
          { name: 'Thumbnail', element: 'img', classes: ['img-thumbnail'] },
          { name: 'Rounded frame', element: 'img', classes: ['rounded', 'framed'] },
          { name: 'Framed shadow', element: 'img', classes: ['framed', 'shadow'] },
          { name: 'Shadow', element: 'img', classes: ['shadow'] },
          { name: 'Image shadow', element: 'img', classes: ['image-shadow'] },
        ],
      },
    });
    editor.setData('<figure class="image image-left"><img src="/fileadmin/test.jpg" data-htmlarea-file-uid="1" data-htmlarea-file-table="sys_file" width="300" height="200"></figure>');
  });

  afterEach(async () => {
    await editor.destroy();
    element.remove();
    vi.unstubAllGlobals();
  });

  it('adds the classes of each applied style to the existing classes', () => {
    const image = selectImage();

    editor.execute('style', { styleName: 'Float start' });
    editor.execute('style', { styleName: 'Thumbnail' });

    expect(classesOf(image)).toEqual(['float-start', 'image', 'image-left', 'img-thumbnail']);
  });

  it('does not repeat a class that the image already has', () => {
    const image = selectImage();

    editor.execute('style', { styleName: 'Rounded frame' });
    editor.execute('style', { styleName: 'Framed shadow' });

    expect(classesOf(image)).toEqual(['framed', 'image', 'image-left', 'rounded', 'shadow']);
  });

  it('removes only the classes of the removed style', () => {
    const image = selectImage();

    editor.execute('style', { styleName: 'Float start' });
    editor.execute('style', { styleName: 'Thumbnail' });
    editor.execute('style', { styleName: 'Float start' });

    expect(classesOf(image)).toEqual(['image', 'image-left', 'img-thumbnail']);
  });

  it('keeps a class that another active style still uses', () => {
    const image = selectImage();

    editor.execute('style', { styleName: 'Rounded frame' });
    editor.execute('style', { styleName: 'Framed shadow' });
    editor.execute('style', { styleName: 'Rounded frame' });

    expect(classesOf(image)).toEqual(['framed', 'image', 'image-left', 'shadow']);
  });

  it('writes the remaining classes to the figure', () => {
    selectImage();

    editor.execute('style', { styleName: 'Float start' });
    editor.execute('style', { styleName: 'Thumbnail' });
    editor.execute('style', { styleName: 'Float start' });

    expect(editor.getData()).toContain('class="image image-left img-thumbnail"');
  });

  it('keeps the style classes when the toolbar changes the alignment', () => {
    const image = selectImage();

    editor.execute('style', { styleName: 'Image shadow' });
    editor.execute('setImageStyle', { value: 'image-center' });

    expect(classesOf(image)).toEqual(['image', 'image-center', 'image-shadow']);
    expect(editor.commands.get('setImageStyle').value).toBe('image-center');
  });

  it('finds the classes of a style in a class attribute with other whitespace', () => {
    const image = selectImage();
    editor.model.change((writer) => writer.setAttribute('class', 'image\nimage-left\tfloat-start', image));

    expect(editor.commands.get('style').value).toContain('Float start');
  });

  // Same as the style command does for every other element: a class that another
  // active style also has stays (ckeditor/ckeditor5#11748).
  it('keeps the classes of a style that are part of another active style', () => {
    const image = selectImage();

    editor.execute('style', { styleName: 'Framed shadow' });
    editor.execute('style', { styleName: 'Shadow' });

    expect(classesOf(image)).toEqual(['framed', 'image', 'image-left', 'shadow']);
  });
});
