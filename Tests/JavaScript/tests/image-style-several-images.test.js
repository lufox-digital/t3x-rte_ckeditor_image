/*
 * Copyright (c) 2025-2026 Lufox Digital GmbH
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

/**
 * A style of the style dropdown acts on every block image in the selection,
 * and shows as active when one of them has it (#1014).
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

const figure = (classes) => `<figure class="${classes}"><img src="/fileadmin/test.jpg" data-htmlarea-file-uid="1" data-htmlarea-file-table="sys_file" width="300" height="200"></figure>`;

const classesOf = (image) => (image.getAttribute('class') ?? '').split(' ').filter(Boolean).sort();

function selectBothImages() {
  const images = Array.from(editor.model.document.getRoot().getChildren()).filter((node) => node.is('element', 'typo3image'));
  expect(images).toHaveLength(2);
  const [first, second] = images;
  editor.model.change((writer) => writer.setSelection(writer.createRange(writer.createPositionBefore(first), writer.createPositionAfter(second))));
  const selectedBlocks = Array.from(editor.model.document.selection.getSelectedBlocks());
  expect(selectedBlocks).toContain(first);
  expect(selectedBlocks).toContain(second);
  return [first, second];
}

describe('style dropdown on several selected block images', () => {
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
          { name: 'Thumbnail', element: 'img', classes: ['img-thumbnail'] },
          { name: 'Lead', element: 'p', classes: ['lead'] },
        ],
      },
    });
  });

  afterEach(async () => {
    await editor.destroy();
    element.remove();
    vi.unstubAllGlobals();
  });

  it('applies a style to every selected image', () => {
    editor.setData(figure('image image-left') + '<p>Text</p>' + figure('image image-right'));
    const [first, second] = selectBothImages();
    expect(editor.commands.get('style').enabledStyles).toContain('Thumbnail');
    expect(editor.commands.get('style').value).not.toContain('Thumbnail');

    editor.execute('style', { styleName: 'Thumbnail' });

    expect([classesOf(first), classesOf(second)]).toEqual([
      ['image', 'image-left', 'img-thumbnail'],
      ['image', 'image-right', 'img-thumbnail'],
    ]);
  });

  it('removes an active style from every selected image when only the second image has it', () => {
    editor.setData(figure('image image-left') + '<p>Text</p>' + figure('image image-right img-thumbnail'));
    const [first, second] = selectBothImages();
    expect(editor.commands.get('style').value).toContain('Thumbnail');

    editor.execute('style', { styleName: 'Thumbnail' });

    expect([classesOf(first), classesOf(second)]).toEqual([
      ['image', 'image-left'],
      ['image', 'image-right'],
    ]);
  });

  it('removes an active style from every selected image when only the first image has it', () => {
    editor.setData(figure('image image-left img-thumbnail') + '<p>Text</p>' + figure('image image-right'));
    const [first, second] = selectBothImages();
    expect(editor.commands.get('style').value).toContain('Thumbnail');

    editor.execute('style', { styleName: 'Thumbnail' });

    expect([classesOf(first), classesOf(second)]).toEqual([
      ['image', 'image-left'],
      ['image', 'image-right'],
    ]);
  });

  it('leaves a selected image alone when a paragraph style is applied', () => {
    editor.setData(figure('image image-left') + '<p>Text</p>' + figure('image image-right'));
    const root = editor.model.document.getRoot();
    const [first, paragraph, second] = Array.from(root.getChildren());
    editor.model.change((writer) => writer.setSelection(writer.createRange(writer.createPositionAt(paragraph, 0), writer.createPositionAfter(second))));
    expect(editor.commands.get('style').enabledStyles).toContain('Lead');

    editor.execute('style', { styleName: 'Lead' });

    expect([classesOf(first), classesOf(second)]).toEqual([
      ['image', 'image-left'],
      ['image', 'image-right'],
    ]);
    expect(editor.getData()).toContain('<p class="lead">Text</p>');
  });

  it('removes a style that every selected image has from all of them', () => {
    editor.setData(figure('image image-left img-thumbnail') + figure('image image-right img-thumbnail'));
    const [first, second] = selectBothImages();
    expect(editor.commands.get('style').value).toContain('Thumbnail');

    editor.execute('style', { styleName: 'Thumbnail' });

    expect([classesOf(first), classesOf(second)]).toEqual([
      ['image', 'image-left'],
      ['image', 'image-right'],
    ]);
  });
});
