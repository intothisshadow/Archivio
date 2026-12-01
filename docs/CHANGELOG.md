# Changelog

All notable changes to Archivio are documented here.

## [Unreleased]

### Removed

- The sample images in `icons/`. The folder is now empty.

## [1.2.0] — 2026-12-01

**Upgrade note:** updating overwrites `config.php`. Before uploading, copy the settings you changed into `config.local.php`.

### Added

- On-demand thumbnails: with `enable_on_demand_thumbnails`, the new `thumb.php` creates thumbnails when the browser requests them and stores nothing on disk. Adds `thumbnail_endpoint_url` and `thumbnail_browser_cache_days`. Off by default.
- `config.local.php`: optional file for your own settings, applied on top of the defaults in `config.php`, so updates no longer require copying settings across. `config.local.example.php` is a starting point. Loaded by the new `ConfigService`; a file with an error is logged and ignored.
- `index.php`: added an `@version` tag to the file's header docblock, matching `config.php`'s existing `@version` tag. Kept in sync with `version.php` on every version bump.
- `version.php`: new file, single source of truth for the application version, returning a plain string. Archivio has no admin panel or public-facing version display, so this exists for any future code that needs to read the running version programmatically (an update checker, debug output, log lines, etc.) instead of hardcoding it. `README.md`'s **Version:** line and the `@version` docblock tags in both `config.php` and `index.php` remain the human-facing copies, kept in sync with this file (per the file's own docblock checklist and `CLAUDE.md`) on every version bump.
- `config.php`: added an `@version` tag to the file's header docblock, alongside the existing copyright/license/URL information, so the running config's version can be identified at a glance without checking `README.md`.

### Changed

- Folder pages no longer show a "Folders" heading above the list of folders.
- `docs/TROUBLESHOOTING.md`: settings are now checked in `config.local.php`.
- `README.md`: corrected the folder page layout and `enable_subcategories` descriptions, documented which characters folder names may use, and moved the file and class reference to `docs/ARCHITECTURE.md`.
- `config.php` now holds defaults only. `integration_mode` is `false` and `head_include` / `foot_include` are empty, matching the documented defaults.
- `index.php` (integration mode): all gallery output is now wrapped in `<div class="archivio-gallery">…</div>` instead of being echoed directly into the host page. Previously, Archivio's own markup (headings, breadcrumb, empty-state `<p class="empty-message">`, etc.) could land as a bare direct child of the host site's layout element (e.g. `<main>`), which sometimes collided with host stylesheet selectors that target structural positions such as `main > p:first-of-type` for decorative effects. The new wrapper gives host stylesheets a stable, predictable attachment point and insulates Archivio's content from this class of collision going forward. Standalone mode is unaffected — `View::header()`/`View::footer()` already provide their own `<main class="content">` wrapper.
- Supported PHP range widened to include PHP 8.5 and 8.6, alongside the existing 8.2–8.4 support.

### Fixed

- Folders with characters such as `.`, `'`, `&` or `ä` in their names can now be opened. Previously they showed "Category not found", or opened a different folder with a similar name. Folder paths are now validated instead of having characters removed.
- Thumbnail folders inside the content directory can no longer be opened by URL, and are no longer listed as subfolders.
- `docs/TROUBLESHOOTING.md`: corrected the description of image counts, which always include subfolders.
- `ThumbnailService::generateWithGd()`: removed four `imagedestroy()` calls, which have had no effect since PHP 8.0 (`GdImage` is a garbage-collected object) and started emitting an `E_DEPRECATED` warning under PHP 8.5.

## [1.1.0] — 2026-07-11

### Changed

- **Category and subcategory pages no longer flatten nested subdirectories onto one page.** The frontend now mirrors the `icons/` directory structure exactly: each folder page shows its immediate child folders as clickable cards plus any images placed directly inside it, and images from deeper folders only appear once you browse into them. This replaces the recursive flattening introduced earlier in this same Unreleased cycle.
- `index.php`: the two-level `category`/`subcategory` query parameters were replaced with a generic, repeatable `path[]` array parameter (`UrlService::getPathParam()`) representing an ordered list of directory names from the content root down to the folder being viewed. Navigation is no longer limited to two levels — any folder depth present in `icons/` is browsable. `PathService::resolveWithin($realContentDir, ...$pathSegments)` resolves and security-checks the whole path in a single call using its existing variadic signature. Links generated with the legacy `?category=X&subcategory=Y` scheme still resolve correctly via a fallback in `getPathParam()`.
- `index.php`: folder pages now call `GalleryService::getSubcategories()` (unchanged — already non-recursive) to render child-folder cards, and call `GalleryService::getImages()` with `$recursive = false` so only images sitting directly inside the currently viewed folder are listed. Setting `enable_subcategories` to `false` keeps the prior flatten behavior exactly: only the top-level category is addressable and `getImages()` is called with `$recursive = true`, scanning every image beneath it regardless of nesting depth.
- `UrlService`: `categoryUrl()`, `subcategoryUrl()`, and `pageUrl()` were replaced by a single `pathUrl(array $path, int $page = 1, string $sort = '', string $order = ''): string`, which builds links from a path-segment array instead of separate category/subcategory strings.
- `View::breadcrumb()`: now accepts the full path-segment array and renders one crumb per segment, so breadcrumbs extend automatically to any folder depth (e.g. `Home > Star Trek Voyager > Season 4 > 4x21 The Omega Directive`).
- `View::subcategoryList()` was renamed to `View::folderList()` and now renders child-folder cards for the currently viewed folder at any depth, not just the level directly beneath a category. Its heading text changed from "Subcategories" to "Folders"; CSS class names (`.subcategory-section`, `.subcategory-list`) are unchanged.
- `View::sortControls()` and `View::pagination()`: now build their links from a path-segment array instead of separate `$category` / `$subcategory` string parameters.

### Added

- `UrlService::getPathParam(): array`: reads and sanitizes the `path[]` query parameter into an ordered list of directory names, with a fallback to the legacy `category` / `subcategory` parameters when `path` is absent.
- `GalleryService::getImages()`: now accepts two new optional parameters, `bool $recursive = false` and `array $excludePaths = []`. When `$recursive` is `true`, images are discovered using `RecursiveDirectoryIterator` wrapped in a `RecursiveCallbackFilterIterator`, so every subdirectory beneath the scanned path is included, not just the top level. Directories whose real path is listed in `$excludePaths` (such as thumbnail or cache folders) are pruned before Archivio descends into them, and a visited-path guard prevents symlink cycles. Duplicate entries are filtered by real path, and every discovered file is still verified to be within the configured content directory via `PathService::isWithin()`. The default remains non-recursive, preserving prior behavior for any other caller.

### Changed

- `index.php`: category and subcategory pages now call `GalleryService::getImages()` with `$recursive = true` and the already-computed `$excludedDirs`, so images nested arbitrarily deep beneath the currently selected category or subcategory are discovered and displayed together. Sorting, pagination, thumbnail resolution, and lightbox dimension resolution continue to operate on the resulting merged list exactly as before. Category and subcategory navigation links are unchanged — only the image listing for the currently open folder now scans deeper.

## [1.0.1] — 2026-06-25

### Security

- `GalleryService::isSafeFilename()`: new public method that rejects filenames containing any embedded dangerous extension in any dot-separated segment. Guards against bypass patterns such as `shell.php.jpg` and `image.phtml.png` where a web server may execute a file based on an extension other than the last one. The check is case-insensitive and covers PHP variants (`php`, `php3`–`php8`, `phtml`, `phar`, `phps`), ASP/ASPX/ASHX/ASMX, JSP/JSPX, ColdFusion, CGI/Perl, shell scripts, SSI, and web server configuration files.
- `GalleryService::getImages()`: now calls `isSafeFilename()` on every candidate file before the extension check. Also performs inline MIME type validation using a single shared `finfo` instance per directory scan — files whose MIME type is not in the allowed image list are silently skipped. Previously, MIME validation was only available via `isValidImage()`.
- `GalleryService::countImages()`: now calls `isSafeFilename()` so image counts are consistent with what `getImages()` will actually serve.
- `GalleryService::isValidImage()`: now calls `isSafeFilename()` as an additional guard. Also handles the `false` return value from `finfo::file()` explicitly rather than relying on `in_array()` to reject it implicitly.

## [1.0.0] — 2026-06-23

### Added

- GPL-3.0-only license: `LICENSE` file added at the project root containing the full GNU General Public License v3.0 text.
- Copyright and SPDX license headers added to all PHP source files (`index.php`, `config.php`, `includes/GalleryService.php`, `includes/PathService.php`, `includes/ThumbnailService.php`, `includes/UrlService.php`, `includes/View.php`). Each header carries `Copyright (C) 2025 Ariane` and `SPDX-License-Identifier: GPL-3.0-only`.
- Copyright and SPDX license notices added to `assets/styles.css` and `assets/lightbox.js`.
- `README.md`: new **Developer** section listing developer name, website, and repository URL.
- `README.md`: new **License** section documenting GPL-3.0 user rights and obligations, a link to the `LICENSE` file and the FSF license page, and a third-party component table identifying PhotoSwipe v5 (MIT, CDN-loaded) as a compatible dependency.

### Added

- `site_description` config key: optional HTML string displayed on the home page between the site title and the category list. Leave empty (default) to show nothing. Accepts raw HTML so links, emphasis, and line breaks are all supported.
- `View::description(string $html): string`: renders the home-page description inside a `<div class="site-description">` wrapper; returns an empty string when the value is blank.
- `.site-description` rule in `assets/styles.css`: adds bottom margin and a comfortable line height; all visual styling is left to the site's own stylesheet in integration mode.
- Lightbox support using PhotoSwipe v5 (self-hosted). When thumbnails are enabled and `enable_lightbox` is `true`, clicking a thumbnail opens the full-size image in a PhotoSwipe overlay with keyboard navigation, touch/swipe gestures, pinch-to-zoom, an image counter, captions derived from filenames, and Open Original / Download buttons.
- `ThumbnailService::resolveDimensions()`: reads original image dimensions via `getimagesize()` for the current page's images and adds `pswp_width` / `pswp_height` to the image array. Called only when the lightbox is active, keeping the cost bounded to the visible page.
- `View::lightboxAssetTags()`: returns the `<link>` and `<script>` tags needed to load PhotoSwipe and the lightbox initialiser in integration mode, where `View::header()` is not called.
- `lightbox_cdn` config key: set `true` to load PhotoSwipe from the jsDelivr CDN; set `false` (default) to self-host from `assets/photoswipe/`. When CDN is enabled, `pswpBase` is injected into `window.archivioLightboxConfig` and `lightbox.js` resolves both modules from the CDN URL via a top-level `await Promise.all([ import(…), import(…) ])`. The PhotoSwipe CSS is also served from CDN.
- `assets/lightbox.js`: switched from static ESM imports to dynamic imports keyed off `cfg.pswpBase` so one file works for both CDN and self-hosted deployments.
- `View::lightboxAssetTags(bool $cdn)`: now accepts a `$cdn` parameter and emits the correct CSS URL accordingly.
- `View::header()`: reads `lightbox_cdn` from config and uses CDN or local URL for the PhotoSwipe stylesheet.
- `index.php`: computes `$lightboxCdn` at bootstrap, passes it to `lightboxAssetTags()`, and conditionally sets `pswpBase` in the JS config object.
- `assets/photoswipe/README.md`: installation instructions for the three PhotoSwipe v5 files required in `assets/photoswipe/`.
- New config keys: `enable_lightbox`, `lightbox_caption_source`, `lightbox_show_counter`, `lightbox_keyboard_nav`, `lightbox_touch_gestures`.
- Lightbox CSS in `assets/styles.css`: styles for the custom caption (`.pswp__archivio-caption`), the Open and Download toolbar buttons (`.pswp__button--archivio-open`, `.pswp__button--archivio-download`), the lightbox trigger focus ring, and a reduced-motion rule.

### Changed

- `index.php`: computes `$lightboxEnabled`, `$isGalleryPage`, `$lightboxActive`, and `$lightboxConfigScript` after building content. Calls `ThumbnailService::resolveDimensions()` when the lightbox is active. Emits a `<script>window.archivioLightboxConfig=…</script>` block after the header in standalone mode; in integration mode emits the PhotoSwipe asset tags and config script inline before the gallery content.
- `View::header()`: conditionally includes `<link rel="stylesheet" href="assets/photoswipe/photoswipe.css">` and `<script type="module" src="assets/lightbox.js">` in `<head>` when `enable_lightbox` is `true`.
- `View::imageGrid()`: when `enable_lightbox` is `true` and a thumbnail exists, the `<a>` element gains `class="lightbox-trigger"`, `data-pswp-width`, `data-pswp-height`, `data-caption` (if captions are enabled), and `aria-haspopup="dialog"`.
- `config.php`: added Lightbox section with five new keys and installation note pointing to `assets/photoswipe/README.md`.

### Changed

- Project renamed from **TinyGallery** to **Archivio** across the entire codebase, documentation, and user-facing content.
- `config.php`: default `site_title` value changed from `TinyGallery` to `Archivio`.
- `config.php`: updated comment on `title_var` to reference Archivio.
- `README.md`: all references to TinyGallery replaced with Archivio, including the configuration table default, thumbnail and integration mode descriptions, and code example comments.
- `docs/CHANGELOG.md`: header and all changelog entries updated from TinyGallery to Archivio.
- `docs/TROUBLESHOOTING.md`: all references to TinyGallery replaced with Archivio.
- `TODO.md`: section 2 header updated from TinyGallery to Archivio; all section 3 tasks marked complete.
- No classes, methods, configuration keys, URL parameters, or directory structures were renamed — existing installations require no changes.

### Migration from TinyGallery

Existing installations are fully compatible. No files, directories, URLs, or configuration keys need to change. The only user-visible difference is that new default installations display `Archivio` as the site title. To preserve your current title, ensure `site_title` in `config.php` is set to the value you want.

### Added

- `ThumbnailService` class (`includes/ThumbnailService.php`): resolves, generates, and caches thumbnails. Implements a three-tier priority chain — user-supplied thumbnails → generated thumbnails → original image fallback.
- User-supplied thumbnail support: place pre-generated thumbnails in a mirrored directory structure (e.g. `thumbnails/`) and Archivio serves them in place of originals. Thumbnails may use a different file extension from the source (e.g. `.jpg` source with `.webp` thumbnail).
- Automatic thumbnail generation: generates thumbnails on first request using GD or Imagick, caches them in a configurable directory, and regenerates automatically when the source image is modified. Upscaling is prevented — images smaller than the configured dimensions are not enlarged.
- New config keys: `enable_user_thumbnails`, `user_thumbnail_dir`, `user_thumbnail_url`, `enable_thumbnail_generation`, `thumbnail_cache_dir`, `thumbnail_cache_url`, `thumbnail_width`, `thumbnail_height`, `thumbnail_quality`, `thumbnail_format`.
- `ThumbnailService::detectLibrary()`: probes for Imagick then GD; generation silently disables itself when neither is available.
- `ThumbnailService::excludedRealPaths()`: returns real paths of configured thumbnail directories so they can be excluded from category discovery when stored inside the content directory.
- `GalleryService::getCategories()` now accepts an optional `$excludePaths` parameter to skip specified real paths during discovery.
- Thumbnail links in the image grid: when a thumbnail URL differs from the original image URL, the thumbnail is wrapped in an `<a>` linking to the full-size original.
- Collision-safe cache filenames: the original file extension is encoded into the cache filename (e.g. `photo.jpg` → `photo_jpg.webp`) so two source files sharing a base name but differing in extension produce distinct cache entries.
- `.image-item a` CSS rule: thumbnail links fill the figure cell and inherit the hover border state without decorations.
- Updated `README.md` with thumbnail directory structure examples, configuration reference, permissions guidance, and troubleshooting notes.
- `docs/TROUBLESHOOTING.md` expanded with sections for missing GD/Imagick support, writable cache directories, and AVIF availability.

### Changed

- `index.php`: `ThumbnailService` is now required and loaded alongside the other includes. Thumbnail resolution (`ThumbnailService::resolveAll()`) is applied to the current page's images after pagination, keeping generation work bounded to the visible page. `GalleryService::getCategories()` is called with `$excludedDirs` derived from configured thumbnail paths.
- `config.php`: restructured with a new **Thumbnails — user-supplied** section and a **Thumbnails — automatic generation** section. The `thumbnail_size` comment now notes that the value should be increased when using generated thumbnails.
- `View::imageGrid()`: updated to read the optional `thumb_url` key added by `ThumbnailService`. When `thumb_url` differs from `url`, the thumbnail image is wrapped in an `<a>` linking to the full-size original. When they are equal (no separate thumbnail), the original behaviour is preserved with no link.
- `assets/styles.css`: added `.image-item a` rule so thumbnail links display correctly within the fixed-size figure cell.
- Integration mode: `integration_mode`, `head_include`, `foot_include`, and `title_var` config keys allow Archivio to be embedded inside an existing site layout (fanlisting, personal site, etc.) using external header and footer include files instead of the built-in HTML shell.
- `heading_level` config key: controls the HTML heading level (`<h1>`–`<h6>`) used for category and subcategory titles. Defaults to `1`. Set to `2` when embedding inside a layout that already uses `<h1>` for the site name.
- `View::heading()` now accepts an optional `int $level` parameter (default `1`).
- README Integration Mode section documenting setup steps, stylesheet wiring, and example header/footer include patterns.
- `index.php` refactored: all content is now collected into a `$content` string and `$pageTitle` variable before any output is produced. The render step at the end of the file chooses between the built-in standalone layout and the external integration layout. Previously, `View::header()` and `View::footer()` were called inside multiple early-exit branches; they are now called only once, at the end of the file.
- `config.php` restructured into labelled sections (General, Display, Sorting, Features, Integration Mode) for readability.

### Previous

- Initial implementation of Archivio.
- `config.php` with all user-configurable settings: site title, content directory, content URL, items per page, thumbnail size, default sort field, default sort order, pagination toggle, subcategory toggle, image count toggle, lazy loading toggle.
- `GalleryService` — category discovery, subcategory discovery, image discovery, sort-by-name and sort-by-date, configurable pagination, and recursive and non-recursive image counting.
- `PathService` — secure path resolution with directory-traversal protection, `realpath()`-based validation, image URL generation with percent-encoding, display name conversion, and alt text derivation from filenames.
- `UrlService` — `$_GET` parameter sanitization, integer parameter reading, and URL builders for category, subcategory, and page links.
- `View` — HTML rendering helpers for the document shell, breadcrumb navigation, category list, subcategory list, sort controls, image grid, pagination, headings, and error notices. All output is escaped with `htmlspecialchars()`.
- Responsive CSS grid layout using `auto-fill` and `minmax()`, sized by `--thumb-size` CSS custom property.
- Light and dark mode via `@media (prefers-color-scheme: dark)`.
- Accessible markup: semantic HTML5, `aria-label`, `aria-current`, visible focus states, and alt text on every image.
- Lazy loading via the `loading="lazy"` attribute (configurable).
- Support for PNG, GIF, JPG/JPEG, WebP, and AVIF images.
- Hidden file and directory filtering.
- Empty-category message.
- User-facing error messages that do not expose filesystem paths.
- `README.md` with installation instructions, configuration reference, and URL structure.
- `docs/TROUBLESHOOTING.md` with common issue resolutions.
