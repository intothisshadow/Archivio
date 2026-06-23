/**
 * Archivio — Lightbox
 * PhotoSwipe v5 initializer. Loaded from jsDelivr CDN.
 *
 * Copyright (C) 2025 Ariane
 * SPDX-License-Identifier: GPL-3.0-only
 * https://coding.unloved-heart.net/scripts/archivio
 *
 * Configuration is read from window.archivioLightboxConfig set by PHP.
 */

import PhotoSwipeLightbox from 'https://cdn.jsdelivr.net/npm/photoswipe@5/dist/photoswipe-lightbox.esm.js';
import PhotoSwipe         from 'https://cdn.jsdelivr.net/npm/photoswipe@5/dist/photoswipe.esm.js';

const cfg = window.archivioLightboxConfig || {};

const showCounter  = cfg.showCounter  !== false;
const keyboard     = cfg.keyboard     !== false;
const touch        = cfg.touch        !== false;
const showCaptions = cfg.showCaptions !== false;

const lightbox = new PhotoSwipeLightbox({
    gallery:  '.image-grid',
    children: 'a.lightbox-trigger',
    pswpModule: PhotoSwipe,

    counterEl: showCounter,
    arrowKeys: keyboard,
    escKey:    keyboard,
    trapFocus:   true,
    returnFocus: true,

    allowPanToNext:      touch,
    pinchToClose:        touch,
    closeOnVerticalDrag: touch,

    showHideAnimationType: 'fade',
    showAnimationDuration: 200,
    hideAnimationDuration: 200,
});

// -------------------------------------------------------------------------
// Custom UI elements
// -------------------------------------------------------------------------

lightbox.on('uiRegister', function () {

    // Caption — positioned at the bottom of the overlay
    if (showCaptions) {
        this.ui.registerElement({
            name:     'archivio-caption',
            order:    9,
            isButton: false,
            appendTo: 'root',
            onInit:   (el, pswp) => {
                pswp.on('change', () => {
                    const caption = pswp.currSlide.data.element?.dataset?.caption || '';
                    el.textContent = caption;
                    if (caption) {
                        el.removeAttribute('hidden');
                    } else {
                        el.setAttribute('hidden', '');
                    }
                });
            }
        });
    }

    // "Open original" — SVG icon button, matches close / zoom visual style.
    // Uses onInit (not onClick) so the pswp instance is reliably in scope.
    this.ui.registerElement({
        name:     'archivio-open',
        title:    'Open in new tab',
        order:    6,
        isButton: true,
        html: {
            isCustomSVG: true,
            // North-east arrow: top-right corner header + diagonal shaft
            inner:     '<path d="M14 6h12v12h-2V10L9 25l-2-2 15-15V8H14V6z" id="pswp__icn-open"/>',
            outlineID: 'pswp__icn-open'
        },
        onInit: (el, pswp) => {
            el.addEventListener('click', () => {
                window.open(pswp.currSlide.data.src, '_blank', 'noopener,noreferrer');
            });
        }
    });

    // "Download" — native <a download> link styled as a PhotoSwipe icon button.
    // href is kept current via pswp.on('change') so the correct file is always
    // downloaded when the user navigates between images without re-opening.
    this.ui.registerElement({
        name:     'archivio-download',
        title:    'Download original',
        order:    7,
        isButton: true,
        tagName:  'a',
        html: {
            isCustomSVG: true,
            // Down-arrow icon — same path used in the PhotoSwipe documentation
            inner:     '<path d="M20.5 14.3 17.1 18V10h-2.2v7.9l-3.4-3.6L10 15.8 15 21l5-5.1-1.5-1.4z" id="pswp__icn-download"/>',
            outlineID: 'pswp__icn-download'
        },
        onInit: (el, pswp) => {
            el.setAttribute('download', '');
            el.setAttribute('target', '_blank');
            el.setAttribute('rel', 'noopener');

            pswp.on('change', () => {
                el.href = pswp.currSlide.data.src;
            });
        }
    });
});

lightbox.init();
