<?php

/**
 * Archivio
 *
 * Copyright (C) 2025 Ariane
 * SPDX-License-Identifier: GPL-3.0-only
 *
 * https://coding.unloved-heart.net/scripts/archivio
 * https://github.com/intothisshadow/Archivio
 */

declare(strict_types=1);

// ---------------------------------------------------------------------------
// Bootstrap
// ---------------------------------------------------------------------------

/** @var array<string, mixed> $config */
$config = require __DIR__ . '/config.php';

require __DIR__ . '/includes/PathService.php';
require __DIR__ . '/includes/UrlService.php';
require __DIR__ . '/includes/GalleryService.php';
require __DIR__ . '/includes/ThumbnailService.php';
require __DIR__ . '/includes/View.php';

// ---------------------------------------------------------------------------
// Validate content directory
// ---------------------------------------------------------------------------

$contentDir     = (string) $config['content_dir'];
$realContentDir = realpath($contentDir);

// ---------------------------------------------------------------------------
// Lightbox — read settings once so all branches can use them
// ---------------------------------------------------------------------------

$lightboxEnabled = (bool) ($config['enable_lightbox'] ?? false);
$isGalleryPage   = false; // set to true only when a gallery page is successfully rendered

// ---------------------------------------------------------------------------
// Build page title and content
// ---------------------------------------------------------------------------

$pageTitle    = '';
$content      = '';
$headingLevel = max(1, min(6, (int) ($config['heading_level'] ?? 1)));

if ($realContentDir === false || !is_dir($realContentDir)) {
    $content = View::error(
        'Content directory not found. '
        . 'Create the icons/ directory and add category subdirectories to get started.'
    );
} else {
    // -----------------------------------------------------------------------
    // Compute directories to exclude from category and image discovery
    // (thumbnail and cache folders may live inside the content directory)
    // -----------------------------------------------------------------------

    $excludedDirs = ThumbnailService::excludedRealPaths($config);

    // -----------------------------------------------------------------------
    // Read and validate query parameters
    // -----------------------------------------------------------------------

    $category    = UrlService::getParam('category');
    $subcategory = UrlService::getParam('subcategory');
    $sort        = UrlService::getParam('sort', (string) $config['default_sort']);
    $order       = UrlService::getParam('order', (string) $config['default_order']);
    $page        = UrlService::getIntParam('page', 1);

    if (!in_array($sort, ['name', 'date'], true)) {
        $sort = (string) $config['default_sort'];
    }

    if (!in_array($order, ['asc', 'desc'], true)) {
        $order = (string) $config['default_order'];
    }

    // -----------------------------------------------------------------------
    // Home page — category list
    // -----------------------------------------------------------------------

    if ($category === '') {
        $categories = GalleryService::getCategories($realContentDir, $excludedDirs);
        $pageTitle  = (string) $config['site_title'];
        $content    = View::heading((string) $config['site_title'], $headingLevel)
            . View::description((string) ($config['site_description'] ?? ''))
            . View::categoryList($categories, $config);
    } else {
        // -------------------------------------------------------------------
        // Category page
        // -------------------------------------------------------------------

        $categoryPath = PathService::resolveWithin($realContentDir, $category);

        if ($categoryPath === false) {
            $content = View::error('Category not found.');
        } else {
            $categoryDisplay    = PathService::displayName($category);
            $subcategoryDisplay = '';
            $imagePath          = $categoryPath;

            // ---------------------------------------------------------------
            // Subcategory resolution
            // ---------------------------------------------------------------

            if ($subcategory !== '' && (bool) $config['enable_subcategories']) {
                $subcategoryPath = PathService::resolveWithin($categoryPath, $subcategory);

                if ($subcategoryPath === false) {
                    $pageTitle = $categoryDisplay;
                    $content   = View::error('Subcategory not found.');
                } else {
                    $subcategoryDisplay = PathService::displayName($subcategory);
                    $imagePath          = $subcategoryPath;
                }
            }

            // ---------------------------------------------------------------
            // Image discovery, sorting, pagination, and thumbnail resolution
            // ---------------------------------------------------------------

            if ($content === '') {
                $contentUrl = (string) $config['content_url'];
                $allImages  = GalleryService::getImages($imagePath, $realContentDir, $contentUrl);
                $allImages  = GalleryService::sortImages($allImages, $sort, $order);

                $pageTitle        = $subcategoryDisplay !== '' ? $subcategoryDisplay : $categoryDisplay;
                $enablePagination = (bool) $config['enable_pagination'];

                if ($enablePagination) {
                    $paginated   = GalleryService::paginate($allImages, $page, (int) $config['items_per_page']);
                    /** @var array<int, array{path: string, url: string, name: string, file: string, ext: string, mtime: int}> $pageImages */
                    $pageImages  = $paginated['items'];
                    $totalPages  = $paginated['pages'];
                    $currentPage = $paginated['page'];
                } else {
                    $pageImages  = $allImages;
                    $totalPages  = 1;
                    $currentPage = 1;
                }

                // Resolve thumbnails for the current page only, so generation
                // work is bounded to the images actually being displayed.
                if (ThumbnailService::isEnabled($config)) {
                    $pageImages = ThumbnailService::resolveAll($pageImages, $config, $realContentDir);
                }

                // When the lightbox is enabled, read the original image
                // dimensions so PhotoSwipe can pre-size the overlay before the
                // full image loads. Only the current page's images are processed.
                if ($lightboxEnabled && ThumbnailService::isEnabled($config)) {
                    $pageImages = ThumbnailService::resolveDimensions($pageImages);
                }

                $content = View::breadcrumb($category, $subcategory, $categoryDisplay, $subcategoryDisplay)
                    . View::heading($pageTitle, $headingLevel);

                if ($subcategory === '' && (bool) $config['enable_subcategories']) {
                    $subcategories = GalleryService::getSubcategories($categoryPath);

                    if (!empty($subcategories)) {
                        $content .= View::subcategoryList($subcategories, $category, $config);
                    }
                }

                $content .= View::sortControls($sort, $order, $category, $subcategory)
                    . View::imageGrid($pageImages, $config)
                    . View::pagination($currentPage, $totalPages, $category, $subcategory, $sort, $order);

                $isGalleryPage = true;
            }
        }
    }
}

// ---------------------------------------------------------------------------
// Lightbox — build the JS config script emitted into the page
// ---------------------------------------------------------------------------

// The lightbox is active on gallery pages when the feature is enabled and at
// least one thumbnail source is configured. The JS initialiser finds triggers
// on its own; if none exist (e.g. all images serve as their own thumbnails)
// PhotoSwipe simply finds no gallery elements and exits silently.
$lightboxActive = $lightboxEnabled
    && ThumbnailService::isEnabled($config)
    && $isGalleryPage;

$lightboxConfigScript = '';

if ($lightboxActive) {
    $lbConfig = [
        'showCounter'  => (bool) ($config['lightbox_show_counter']   ?? true),
        'keyboard'     => (bool) ($config['lightbox_keyboard_nav']   ?? true),
        'touch'        => (bool) ($config['lightbox_touch_gestures'] ?? true),
        'showCaptions' => ((string) ($config['lightbox_caption_source'] ?? 'filename')) === 'filename',
    ];

    $encoded = json_encode($lbConfig);
    if ($encoded !== false) {
        $lightboxConfigScript = '<script>window.archivioLightboxConfig=' . $encoded . ';</script>' . "\n";
    }
}

// ---------------------------------------------------------------------------
// Render
// ---------------------------------------------------------------------------

$integrationMode = (bool) ($config['integration_mode'] ?? false);

if ($integrationMode) {
    $headInclude = (string) ($config['head_include'] ?? '');
    $footInclude = (string) ($config['foot_include'] ?? '');
    $titleVar    = (string) ($config['title_var'] ?? 'pageTitle');

    // Set the page title variable expected by the external header include.
    if ($titleVar !== '' && $pageTitle !== '') {
        $$titleVar = $pageTitle;
    }

    if ($headInclude !== '' && is_file($headInclude)) {
        require $headInclude;
    }

    // Inject only the structural layout CSS needed for the grid to work.
    // Visual styling (borders, colours, hover states) is intentionally omitted
    // so the site's own stylesheet (e.g. icons.css) remains in full control.
    $thumbSize = (int) ($config['thumbnail_size'] ?? 100);
    echo '<style>' . "\n";
    echo ':root { --thumb-size: ' . $thumbSize . 'px; --gap: 0.5rem; }' . "\n";
    echo '.image-grid { list-style: none; margin: 0 0 1.25rem; padding: 0; display: grid; grid-template-columns: repeat(auto-fill, minmax(var(--thumb-size), 1fr)); gap: var(--gap); }' . "\n";
    echo '.image-item { display: flex; align-items: center; justify-content: center; }' . "\n";
    echo '.image-item figure { margin: 0; width: var(--thumb-size); height: var(--thumb-size); overflow: hidden; }' . "\n";
    echo '.image-item img { display: block; max-width: calc(var(--thumb-size) - 8px); max-height: calc(var(--thumb-size) - 8px); width: auto; height: auto; object-fit: contain; }' . "\n";
    echo '</style>' . "\n";

    // In integration mode the head_include cannot be modified to load lightbox
    // assets, so emit them directly into the body when the lightbox is active.
    // <link rel="stylesheet"> is valid in the body per HTML5.
    if ($lightboxActive) {
        echo View::lightboxAssetTags();
        echo $lightboxConfigScript;
    }

    echo $content;

    if ($footInclude !== '' && is_file($footInclude)) {
        require $footInclude;
    }
} else {
    echo View::header($config, $pageTitle);
    // The lightbox config must be in the page before the deferred ES module
    // executes. An inline <script> always runs before deferred scripts, so
    // placement here — between <head> and the gallery content — is correct.
    echo $lightboxConfigScript;
    echo $content;
    echo View::footer();
}
