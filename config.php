<?php

/**
 * Archivio
 *
 * @version 1.1.0
 *
 * Copyright (C) 2025 Ariane
 * SPDX-License-Identifier: GPL-3.0-only
 *
 * https://coding.unloved-heart.net/scripts/archivio
 * https://github.com/intothisshadow/Archivio
 *
 * Default settings. Updates overwrite this file: put your own settings in
 * config.local.php (see config.local.example.php).
 */

declare(strict_types=1);

return [
    // -------------------------------------------------------------------------
    // General
    // -------------------------------------------------------------------------

    // Site title displayed in the browser tab and page header.
    'site_title' => 'Archivio',

    // Optional description shown on the home page, above the category list.
    // Accepts HTML (links, emphasis, line breaks, etc.) — leave empty to show nothing.
    'site_description' => '',

    // Absolute filesystem path to the images directory.
    'content_dir' => __DIR__ . '/icons',

    // URL path to the images directory, relative to the site root.
    'content_url' => 'icons',

    // -------------------------------------------------------------------------
    // Display
    // -------------------------------------------------------------------------

    // Number of images displayed per page when pagination is enabled.
    'items_per_page' => 60,

    // CSS pixel size applied to each image cell in the grid.
    // For small images (icons, avatars) this is typically 100.
    // For larger images with thumbnails, increase this value to match your
    // thumbnail dimensions (e.g. 200 or 300).
    'thumbnail_size' => 100,

    // Heading level used for category and subcategory page titles.
    // Use 1 in standalone mode. Use 2 when embedding inside a layout that
    // already uses <h1> for the site name.
    'heading_level' => 1,

    // -------------------------------------------------------------------------
    // Sorting
    // -------------------------------------------------------------------------

    // Default sort field: 'name' or 'date'.
    'default_sort' => 'name',

    // Default sort direction: 'asc' or 'desc'.
    'default_order' => 'asc',

    // -------------------------------------------------------------------------
    // Features
    // -------------------------------------------------------------------------

    // Set to false to display all images on a single page.
    'enable_pagination' => true,

    // Set to false to hide second-level directories and treat all images as flat.
    'enable_subcategories' => true,

    // Set to false to hide image counts next to category and subcategory names.
    'show_image_counts' => true,

    // Set to false to disable the loading="lazy" attribute on images.
    'enable_lazy_loading' => true,

    // -------------------------------------------------------------------------
    // Thumbnails — user-supplied
    // -------------------------------------------------------------------------

    // Set to true to serve pre-generated thumbnails from user_thumbnail_dir
    // instead of the original images in the grid.
    // The thumbnail directory must mirror the icons/ directory structure.
    // Example:
    //   icons/TV_Shows/Character_A/image01.jpg
    //   thumbnails/TV_Shows/Character_A/image01.jpg   (or .webp, etc.)
    'enable_user_thumbnails' => false,

    // Absolute filesystem path to the user-supplied thumbnail directory.
    // Ignored when enable_user_thumbnails is false.
    'user_thumbnail_dir' => __DIR__ . '/thumbnails',

    // URL path to the user-supplied thumbnail directory, relative to the site root.
    // Must be publicly accessible so the browser can load the thumbnail images.
    'user_thumbnail_url' => 'thumbnails',

    // -------------------------------------------------------------------------
    // Thumbnails — automatic generation
    // -------------------------------------------------------------------------

    // Set to true to generate thumbnails automatically on first request.
    // Requires the GD or Imagick PHP extension.
    // Generated thumbnails are cached in thumbnail_cache_dir.
    // Thumbnails are regenerated automatically when the source image changes.
    'enable_thumbnail_generation' => false,

    // Absolute filesystem path to the generated thumbnail cache directory.
    // This directory must be writable by the web server process.
    // Recommended: create this directory outside the icons/ folder.
    // Example: __DIR__ . '/thumbnail_cache'
    'thumbnail_cache_dir' => __DIR__ . '/thumbnail_cache',

    // URL path to the generated thumbnail cache directory, relative to the site root.
    // Must be publicly accessible so the browser can load the cached thumbnails.
    'thumbnail_cache_url' => 'thumbnail_cache',

    // Maximum width of generated thumbnails in pixels.
    // Images narrower than this value are not upscaled.
    'thumbnail_width' => 200,

    // Maximum height of generated thumbnails in pixels.
    // Images shorter than this value are not upscaled.
    'thumbnail_height' => 200,

    // Quality for generated JPEG, WebP, and AVIF thumbnails (0–100).
    // For PNG, this is mapped inversely to the compression level (0–9).
    'thumbnail_quality' => 85,

    // Output format for generated thumbnails.
    // 'source'  — preserve the original image format (default, safest option).
    // 'webp'    — convert all thumbnails to WebP (smaller files, modern browsers).
    // 'jpeg'    — convert all thumbnails to JPEG (no transparency support).
    // 'png'     — convert all thumbnails to PNG (lossless, larger files).
    // 'avif'    — convert all thumbnails to AVIF (requires server support).
    'thumbnail_format' => 'source',

    // -------------------------------------------------------------------------
    // Thumbnails — on demand
    // -------------------------------------------------------------------------

    // Set to true to create thumbnails each time the browser requests one,
    // without storing any thumbnail files. Requires GD or Imagick, and uses
    // more CPU than cached generation. Replaces enable_thumbnail_generation
    // while enabled. Uses the size, quality, and format settings above.
    'enable_on_demand_thumbnails' => false,

    // URL of thumb.php. Change only if it is not reachable next to your
    // gallery page.
    'thumbnail_endpoint_url' => 'thumb.php',

    // Number of days browsers may cache an on-demand thumbnail.
    'thumbnail_browser_cache_days' => 30,

    // -------------------------------------------------------------------------
    // Lightbox
    // -------------------------------------------------------------------------

    // Set to true to open full-size images in a PhotoSwipe lightbox when a
    // thumbnail is clicked. Has no effect when thumbnails are disabled.
    // PhotoSwipe is loaded from the jsDelivr CDN — no local files needed.
    'enable_lightbox' => false,

    // Caption source for lightbox images.
    // 'filename' — derive captions from the image filename (default).
    // ''         — disable captions entirely.
    'lightbox_caption_source' => 'filename',

    // Set to true to display an image position counter in the lightbox
    // (for example, "3 of 24").
    'lightbox_show_counter' => true,

    // Set to true to enable keyboard navigation.
    // Left/Right arrows move between images; Escape closes the lightbox.
    'lightbox_keyboard_nav' => true,

    // Set to true to enable swipe and pinch gestures on touch devices.
    'lightbox_touch_gestures' => true,

    // -------------------------------------------------------------------------
    // Integration mode
    // -------------------------------------------------------------------------

    // Set to true to use your own site header and footer instead of the
    // built-in HTML document shell. When enabled, index.php includes the files
    // specified by head_include and foot_include instead of calling
    // View::header() and View::footer().
    'integration_mode' => false,

    // Absolute filesystem path to your site's header include file.
    // Required when integration_mode is true.
    // Example: __DIR__ . '/../skinnerhead.php'
    'head_include'     => '',

    // Absolute filesystem path to your site's footer include file.
    // Required when integration_mode is true.
    // Example: __DIR__ . '/../skinnerfoot.php'
    'foot_include'     => '',

    // The PHP variable name your header include expects for the page title.
    // Archivio will set this variable before including head_include.
    // Set to '' to skip setting any variable.
    'title_var' => 'pageTitle',
];
