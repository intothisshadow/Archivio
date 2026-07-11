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

/**
 * HTML rendering helpers.
 * All output is escaped with htmlspecialchars before being returned.
 */
class View
{
    // -------------------------------------------------------------------------
    // Utility
    // -------------------------------------------------------------------------

    /**
     * Escape a value for safe HTML output.
     */
    public static function esc(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    // -------------------------------------------------------------------------
    // Document shell
    // -------------------------------------------------------------------------

    /**
     * Render the opening HTML document, <head>, and <body> up to <main>.
     *
     * When the lightbox is enabled, PhotoSwipe's CSS and the lightbox module
     * script are loaded here so they are ready before any user interaction.
     *
     * @param array<string, mixed> $config
     */
    public static function header(array $config, string $pageTitle = ''): string
    {
        $siteTitle = self::esc((string) $config['site_title']);
        $docTitle  = $pageTitle !== ''
            ? self::esc($pageTitle) . ' — ' . $siteTitle
            : $siteTitle;
        $thumbSize = (int) $config['thumbnail_size'];

        $html  = '<!DOCTYPE html>' . "\n";
        $html .= '<html lang="en">' . "\n";
        $html .= '<head>' . "\n";
        $html .= '<meta charset="UTF-8">' . "\n";
        $html .= '<meta name="viewport" content="width=device-width, initial-scale=1.0">' . "\n";
        $html .= '<title>' . $docTitle . '</title>' . "\n";
        $html .= '<link rel="stylesheet" href="assets/styles.css">' . "\n";
        $html .= '<style>:root { --thumb-size: ' . $thumbSize . 'px; }</style>' . "\n";

        if ((bool) ($config['enable_lightbox'] ?? false)) {
            $html .= '<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/photoswipe@5/dist/photoswipe.css">' . "\n";
            $html .= '<script type="module" src="assets/lightbox.js"></script>' . "\n";
        }

        $html .= '</head>' . "\n";
        $html .= '<body>' . "\n";
        $html .= '<header class="site-header">' . "\n";
        $html .= '<a href="?" class="site-title">' . $siteTitle . '</a>' . "\n";
        $html .= '</header>' . "\n";
        $html .= '<main class="content">' . "\n";

        return $html;
    }

    /**
     * Render the closing </main> and </body></html> tags.
     */
    public static function footer(): string
    {
        return '</main>' . "\n" . '</body>' . "\n" . '</html>' . "\n";
    }

    /**
     * Return the <link> and <script> tags needed to run the lightbox in
     * integration mode, where View::header() is not called.
     * Emit these before the gallery content so assets are in scope when the
     * ES module executes (modules are always deferred, but this keeps the
     * ordering intuitive).
     */
    public static function lightboxAssetTags(): string
    {
        // PhotoSwipe CSS from CDN
        $html  = '<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/photoswipe@5/dist/photoswipe.css">' . "\n";
        $html .= '<script type="module" src="assets/lightbox.js"></script>' . "\n";

        // Inline styles for Archivio's custom lightbox elements.
        // Inlined here so they are present in integration mode regardless of
        // how the host site loads external stylesheets.
        $html .= '<style>' . "\n";
        $html .= '.pswp__archivio-caption{position:absolute;left:50%;bottom:1rem;transform:translateX(-50%);max-width:calc(100vw - 8rem);padding:.25rem .75rem;background:rgba(0,0,0,.55);color:#fff;font-size:.875rem;border-radius:3px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;pointer-events:none;z-index:1}' . "\n";
        $html .= '.pswp__archivio-caption[hidden]{display:none}' . "\n";
        $html .= '</style>' . "\n";

        return $html;
    }

    // -------------------------------------------------------------------------
    // Navigation
    // -------------------------------------------------------------------------

    /**
     * Render a breadcrumb trail for the currently viewed folder.
     *
     * $pathSegments is the ordered list of raw directory names from the
     * content root down to the current folder (as returned by
     * UrlService::getPathParam()). Every segment except the last is a link
     * to that ancestor folder; the last segment is the current page and is
     * rendered as plain text.
     *
     * @param string[] $pathSegments
     */
    public static function breadcrumb(array $pathSegments): string
    {
        if (empty($pathSegments)) {
            return '';
        }

        $html  = '<nav class="breadcrumb" aria-label="Breadcrumb">' . "\n";
        $html .= '<ol>' . "\n";
        $html .= '<li><a href="?">Home</a></li>' . "\n";

        $lastIndex  = count($pathSegments) - 1;
        $crumbPath  = [];

        foreach ($pathSegments as $index => $segment) {
            $crumbPath[] = $segment;
            $display     = self::esc(PathService::displayName($segment));

            if ($index === $lastIndex) {
                $html .= '<li aria-current="page">' . $display . '</li>' . "\n";
            } else {
                $url   = self::esc(UrlService::pathUrl($crumbPath));
                $html .= '<li><a href="' . $url . '">' . $display . '</a></li>' . "\n";
            }
        }

        $html .= '</ol>' . "\n";
        $html .= '</nav>' . "\n";

        return $html;
    }

    /**
     * Render a page heading at the given level (1–6).
     * The level is controlled by the heading_level config key.
     */
    public static function heading(string $text, int $level = 1): string
    {
        $level = max(1, min(6, $level));
        $tag   = 'h' . $level;

        return '<' . $tag . '>' . self::esc($text) . '</' . $tag . '>' . "\n";
    }

    /**
     * Render an optional site description on the home page.
     *
     * The value is treated as raw HTML so the site owner can include
     * links, emphasis, line breaks, etc. in config.php. It is never
     * populated from user input, so no escaping is applied here.
     * Returns an empty string when $html is blank.
     */
    public static function description(string $html): string
    {
        $html = trim($html);

        if ($html === '') {
            return '';
        }

        return '<div class="site-description">' . "\n" . $html . "\n" . '</div>' . "\n";
    }

    // -------------------------------------------------------------------------
    // Category and folder lists
    // -------------------------------------------------------------------------

    /**
     * Render the home-page category list.
     *
     * @param array<int, array{name: string, display: string, path: string}> $categories
     * @param array<string, mixed> $config
     */
    public static function categoryList(array $categories, array $config): string
    {
        if (empty($categories)) {
            return '<p class="empty-message">No categories found. '
                . 'Add subdirectories to the <code>icons/</code> folder to get started.</p>' . "\n";
        }

        $showCounts = (bool) $config['show_image_counts'];

        $html = '<ul class="category-list">' . "\n";

        foreach ($categories as $cat) {
            $url     = self::esc(UrlService::pathUrl([$cat['name']]));
            $display = self::esc($cat['display']);
            $count   = '';

            if ($showCounts) {
                // Recursive count: gives a total across the whole category
                // tree regardless of how folder navigation is structured.
                $n     = GalleryService::countImages($cat['path'], true);
                $label = $n === 1 ? 'image' : 'images';
                $count = ' <span class="count">(' . $n . ' ' . $label . ')</span>';
            }

            $html .= '<li>';
            $html .= '<a href="' . $url . '">' . $display . '</a>';
            $html .= $count;
            $html .= '</li>' . "\n";
        }

        $html .= '</ul>' . "\n";

        return $html;
    }

    /**
     * Render the list of immediate child folders within the currently
     * viewed folder. Used at every level of navigation (category,
     * subcategory, and any deeper folder) so browsing mirrors the
     * filesystem structure exactly — each folder card links one level
     * deeper without flattening anything beneath it.
     *
     * @param array<int, array{name: string, display: string, path: string}> $folders
     * @param string[] $parentPath Path segments of the folder currently being viewed.
     * @param array<string, mixed> $config
     */
    public static function folderList(array $folders, array $parentPath, array $config): string
    {
        if (empty($folders)) {
            return '';
        }

        $showCounts = (bool) $config['show_image_counts'];

        $html  = '<section class="subcategory-section">' . "\n";
        $html .= '<h2>Folders</h2>' . "\n";
        $html .= '<ul class="subcategory-list">' . "\n";

        foreach ($folders as $folder) {
            $url     = self::esc(UrlService::pathUrl([...$parentPath, $folder['name']]));
            $display = self::esc($folder['display']);
            $count   = '';

            if ($showCounts) {
                $n     = GalleryService::countImages($folder['path'], true);
                $label = $n === 1 ? 'image' : 'images';
                $count = ' <span class="count">(' . $n . ' ' . $label . ')</span>';
            }

            $html .= '<li>';
            $html .= '<a href="' . $url . '">' . $display . '</a>';
            $html .= $count;
            $html .= '</li>' . "\n";
        }

        $html .= '</ul>' . "\n";
        $html .= '</section>' . "\n";

        return $html;
    }

    // -------------------------------------------------------------------------
    // Sort controls
    // -------------------------------------------------------------------------

    /**
     * Render the sort field and direction controls.
     *
     * @param string[] $pathSegments Path segments of the folder currently being viewed.
     */
    public static function sortControls(
        string $currentSort,
        string $currentOrder,
        array  $pathSegments
    ): string {
        $fields = ['name' => 'Name', 'date' => 'Date'];

        $html = '<div class="sort-controls" role="group" aria-label="Sort options">' . "\n";
        $html .= '<span class="sort-label">Sort:</span>' . "\n";

        foreach ($fields as $field => $label) {
            $isActive = $currentSort === $field;

            // Clicking the active button toggles direction; clicking an inactive one resets to asc.
            $newOrder = ($isActive && $currentOrder === 'asc') ? 'desc' : 'asc';
            $url      = self::esc(UrlService::pathUrl($pathSegments, 1, $field, $newOrder));

            $ariaCurrent = $isActive ? ' aria-current="true"' : '';
            $activeClass = $isActive ? ' active' : '';
            $indicator   = '';

            if ($isActive) {
                $indicator = $currentOrder === 'asc' ? ' ↑' : ' ↓';
            }

            $html .= '<a href="' . $url . '" class="sort-btn' . $activeClass . '"' . $ariaCurrent . '>';
            $html .= self::esc($label) . $indicator;
            $html .= '</a>' . "\n";
        }

        $html .= '</div>' . "\n";

        return $html;
    }

    // -------------------------------------------------------------------------
    // Image grid
    // -------------------------------------------------------------------------

    /**
     * Render the image grid for the currently viewed folder.
     *
     * Each image may carry a 'thumb_url' key set by ThumbnailService::resolveAll().
     * When 'thumb_url' differs from 'url', the thumbnail is wrapped in a link
     * to the full-size original.
     *
     * When the lightbox is enabled, those links become lightbox triggers:
     *   - class="lightbox-trigger" targets them for PhotoSwipe
     *   - data-pswp-width / data-pswp-height supply original dimensions
     *   - data-caption supplies the caption text (when captions are enabled)
     *
     * @param array<int, array{path: string, url: string, name: string, file: string, ext: string, mtime: int, thumb_url?: string, pswp_width?: int, pswp_height?: int}> $images
     * @param array<string, mixed> $config
     */
    public static function imageGrid(array $images, array $config): string
    {
        if (empty($images)) {
            return '<p class="empty-message">No images found in this category.</p>' . "\n";
        }

        $lazy          = (bool) $config['enable_lazy_loading'];
        $loading       = $lazy ? ' loading="lazy"' : '';
        $enableLightbox = (bool) ($config['enable_lightbox'] ?? false);
        $useCaption    = $enableLightbox
            && ((string) ($config['lightbox_caption_source'] ?? 'filename')) === 'filename';

        $html = '<ul class="image-grid" role="list">' . "\n";

        foreach ($images as $img) {
            $fullUrl  = self::esc($img['url']);
            $thumbUrl = self::esc($img['thumb_url'] ?? $img['url']);
            $alt      = self::esc(PathService::altText($img['file']));
            $title    = self::esc($img['name']);
            $hasThumb = ($thumbUrl !== $fullUrl);

            $html .= '<li class="image-item">';
            $html .= '<figure>';

            if ($hasThumb) {
                if ($enableLightbox) {
                    $w           = (int) ($img['pswp_width']  ?? 0);
                    $h           = (int) ($img['pswp_height'] ?? 0);
                    $captionAttr = $useCaption ? ' data-caption="' . $alt . '"' : '';

                    $html .= '<a href="' . $fullUrl . '"'
                           . ' class="lightbox-trigger"'
                           . ' data-pswp-width="'  . $w . '"'
                           . ' data-pswp-height="' . $h . '"'
                           . $captionAttr
                           . ' aria-haspopup="dialog"'
                           . ' title="' . $title . '">';
                } else {
                    $html .= '<a href="' . $fullUrl . '" title="View full size: ' . $title . '">';
                }

                $html .= '<img src="' . $thumbUrl . '" alt="' . $alt . '"' . $loading . '>';
                $html .= '</a>';
            } else {
                $html .= '<img src="' . $fullUrl . '" alt="' . $alt . '" title="' . $title . '"' . $loading . '>';
            }

            $html .= '</figure>';
            $html .= '</li>' . "\n";
        }

        $html .= '</ul>' . "\n";

        return $html;
    }

    // -------------------------------------------------------------------------
    // Pagination
    // -------------------------------------------------------------------------

    /**
     * Render pagination navigation for multi-page image results.
     *
     * @param string[] $pathSegments Path segments of the folder currently being viewed.
     */
    public static function pagination(
        int    $currentPage,
        int    $totalPages,
        array  $pathSegments,
        string $sort,
        string $order
    ): string {
        if ($totalPages <= 1) {
            return '';
        }

        $html = '<nav class="pagination" aria-label="Page navigation">' . "\n";

        // Previous button
        if ($currentPage > 1) {
            $url  = self::esc(UrlService::pathUrl($pathSegments, $currentPage - 1, $sort, $order));
            $html .= '<a href="' . $url . '" class="pagination-btn" aria-label="Go to previous page">‹ Previous</a>' . "\n";
        }

        // Page number links — show a sliding window of up to 9 pages.
        $windowStart = max(1, $currentPage - 4);
        $windowEnd   = min($totalPages, $currentPage + 4);

        if ($windowStart > 1) {
            $url  = self::esc(UrlService::pathUrl($pathSegments, 1, $sort, $order));
            $html .= '<a href="' . $url . '" class="pagination-page">1</a>' . "\n";
            if ($windowStart > 2) {
                $html .= '<span class="pagination-ellipsis" aria-hidden="true">…</span>' . "\n";
            }
        }

        for ($i = $windowStart; $i <= $windowEnd; $i++) {
            if ($i === $currentPage) {
                $html .= '<span class="pagination-page current" aria-current="page">' . $i . '</span>' . "\n";
            } else {
                $url  = self::esc(UrlService::pathUrl($pathSegments, $i, $sort, $order));
                $html .= '<a href="' . $url . '" class="pagination-page" aria-label="Go to page ' . $i . '">' . $i . '</a>' . "\n";
            }
        }

        if ($windowEnd < $totalPages) {
            if ($windowEnd < $totalPages - 1) {
                $html .= '<span class="pagination-ellipsis" aria-hidden="true">…</span>' . "\n";
            }
            $url  = self::esc(UrlService::pathUrl($pathSegments, $totalPages, $sort, $order));
            $html .= '<a href="' . $url . '" class="pagination-page" aria-label="Go to page ' . $totalPages . '">' . $totalPages . '</a>' . "\n";
        }

        // Next button
        if ($currentPage < $totalPages) {
            $url  = self::esc(UrlService::pathUrl($pathSegments, $currentPage + 1, $sort, $order));
            $html .= '<a href="' . $url . '" class="pagination-btn" aria-label="Go to next page">Next ›</a>' . "\n";
        }

        $html .= '</nav>' . "\n";

        return $html;
    }

    // -------------------------------------------------------------------------
    // Feedback messages
    // -------------------------------------------------------------------------

    /**
     * Render a user-facing error notice.
     */
    public static function error(string $message): string
    {
        return '<p class="error-message" role="alert">' . self::esc($message) . '</p>' . "\n";
    }
}
