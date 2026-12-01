# History

Long-term archive of completed work, organised by release.

---

## [1.2.0] — 2026-12-01

### Milestone 7 — Local Settings and On-Demand Thumbnails

- **AR-004:** added `ConfigService`, which applies an optional `config.local.php` over the defaults in `config.php`, plus `config.local.example.php` and a `.gitignore` entry. The shipped integration settings were reset to their documented defaults.
- **AR-005:** added on-demand thumbnails: `thumb.php` and `OnDemandThumbnailService` create a thumbnail when the browser requests it and store nothing on disk. Cached generation now renders in memory through the same `ThumbnailService::render()` path.
- **AR-006:** folder names with special characters can be opened. Path segments are validated instead of stripped, and thumbnail folders can no longer be opened by URL.
- **AR-007:** removed the visible "Folders" heading from folder pages; the section keeps an accessible name.
- **AR-001:** wrapped all integration-mode output in `<div class="archivio-gallery">` so host stylesheet structural selectors no longer catch Archivio's markup.
- **AR-002:** added `version.php` as the single source of truth for the version, with `@version` tags in `config.php` and `index.php`.
- Added PHP 8.5 and 8.6 support, and moved the file and class reference from `README.md` to `docs/ARCHITECTURE.md`.

---

## [1.1.0] — 2026-07-11

### Milestone 6 — Folder-Mirrored Navigation

- Added recursive image discovery to `GalleryService::getImages()` via new optional `$recursive` and `$excludePaths` parameters, using `RecursiveDirectoryIterator`/`RecursiveIteratorIterator` wrapped in a `RecursiveCallbackFilterIterator` for excluded-directory pruning and a visited-real-path guard against symlink cycles. The default remains non-recursive, preserving prior behavior for any other caller.
- Replaced the hard-coded two-level `category`/`subcategory` query-parameter model with a generic, repeatable `path[]` array parameter (`UrlService::getPathParam(): array`), so folder navigation works at any depth instead of being capped at category/subcategory. Legacy `?category=X&subcategory=Y` links still resolve via a fallback.
- `index.php` now mirrors the content directory structure exactly: each folder page shows its immediate child folders as clickable cards (`GalleryService::getSubcategories()`, unchanged — already non-recursive) plus any images placed directly inside that folder (`GalleryService::getImages()` called non-recursively). Images from deeper folders no longer appear until a visitor browses into them.
- `enable_subcategories = false` preserves the pre-existing flatten behavior exactly: the top-level category is scanned recursively so every image beneath it, however deeply nested, is displayed together on one page.
- `PathService::resolveWithin($realContentDir, ...$pathSegments)` resolves and security-checks an entire folder path in one call using its existing variadic signature, replacing the previous per-level checks.
- `UrlService::categoryUrl()`, `subcategoryUrl()`, and `pageUrl()` were replaced by a single `pathUrl(array $path, int $page = 1, string $sort = '', string $order = ''): string` that builds links from a path-segment array.
- `View::breadcrumb()` now renders one crumb per path segment, so breadcrumbs extend automatically to any folder depth (e.g. `Home > Star Trek Voyager > Season 4 > 4x21 The Omega Directive`). `View::sortControls()` and `View::pagination()` were updated the same way.
- `View::subcategoryList()` was renamed to `View::folderList()` (heading text changed from "Subcategories" to "Folders") to reflect that it renders child-folder cards at any level, not just the level directly beneath a category.

---

## [1.0.1] — 2026-06-25

### Security — Strengthen Filename Validation

- Added `GalleryService::isSafeFilename()`: rejects filenames where any dot-separated segment after the base name matches a known dangerous server-side extension. Guards against double-extension bypass patterns (`shell.php.jpg`, `image.phtml.png`) that some web server configurations execute based on any extension in the filename. Checks are case-insensitive and cover PHP variants (`php3`–`php8`, `phtml`, `phar`, `phps`), ASP/ASPX/ASHX/ASMX, JSP/JSPX, ColdFusion, CGI/Perl, shell scripts, SSI, and web server configuration files (`.htaccess`, `.htpasswd`).
- `GalleryService::getImages()`: calls `isSafeFilename()` before the extension check; also performs inline MIME type validation using a single shared `finfo` instance per directory scan. Files failing either check are silently skipped. Previously, MIME validation was only available via `isValidImage()`.
- `GalleryService::countImages()`: calls `isSafeFilename()` so image counts are consistent with what `getImages()` will actually serve.
- `GalleryService::isValidImage()`: calls `isSafeFilename()` as a first guard; handles `false` return from `finfo::file()` explicitly.

---

## [1.0.0] — 2026-06-23

### Milestone 1 — Initial Implementation

- Designed the application architecture and file structure.
- Created a configuration system using `config.php`.
- Implemented secure category discovery from the content directory.
- Implemented optional subcategory discovery.
- Built image validation using an extension allowlist and MIME verification.
- Created URL routing using query parameters (`?category=`, `&subcategory=`, `&page=`).
- Validated and sanitized all incoming parameters.
- Implemented configurable sorting options (name / date, asc / desc).
- Implemented configurable pagination.
- Generated category and subcategory image counts.
- Created responsive CSS grid layouts optimised for small images.
- Implemented lazy loading for images.
- Generated accessible alt text from filenames.
- Ensured empty categories display a helpful message.
- Ensured all output is properly escaped with `htmlspecialchars()`.
- Wrote installation and usage instructions in `README.md`.
- Documented configuration options and directory structure examples.

### Milestone 2 — Thumbnail Support

- Maintained full backward compatibility with icon- and avatar-sized images.
- Added support for displaying larger images including wallpapers, photos, and artwork.
- Added `ThumbnailService` class — resolves, generates, and caches thumbnails.
- Implemented three-tier priority chain: user-supplied thumbnails → generated thumbnails → original image fallback.
- User-supplied thumbnails: place pre-generated thumbnails in a mirrored directory structure. Thumbnails may use a different file extension from the source.
- Automatic thumbnail generation using GD or Imagick with automatic fallback handling. Thumbnails are generated on first request, cached, and regenerated when the source image changes. Upscaling is prevented.
- Collision-safe cache filenames: original file extension encoded into cache filename.
- `ThumbnailService::excludedRealPaths()`: thumbnail and cache directories are excluded from category discovery automatically.
- `GalleryService::getCategories()` updated to accept an optional `$excludePaths` parameter.
- Thumbnail links in the image grid: thumbnails wrapped in `<a>` linking to full-size originals when a separate thumbnail URL exists.
- New config keys: `enable_user_thumbnails`, `user_thumbnail_dir`, `user_thumbnail_url`, `enable_thumbnail_generation`, `thumbnail_cache_dir`, `thumbnail_cache_url`, `thumbnail_width`, `thumbnail_height`, `thumbnail_quality`, `thumbnail_format`.
- Updated `README.md` with thumbnail directory structure examples, configuration reference, permissions guidance.
- Added troubleshooting guidance for missing GD/Imagick support, writable cache directories, and AVIF availability.

### Milestone 3 — Rename TinyGallery → Archivio

- Replaced all occurrences of `TinyGallery` with `Archivio` across source code, comments, configuration values, and documentation.
- Updated default `site_title` value in `config.php` from `TinyGallery` to `Archivio`.
- Updated `README.md`, `docs/CHANGELOG.md`, `docs/TROUBLESHOOTING.md`, and `TODO.md`.
- No classes, methods, configuration keys, URL parameters, or directory structures were renamed — existing installations require no changes.
- Added migration guidance for users upgrading from TinyGallery.

### Milestone 4 — Developer Credits and GPL-3.0 Licensing

- Licensed Archivio under the GNU General Public License v3.0 only (`GPL-3.0-only`).
- Added `LICENSE` file containing the complete GPL-3.0 license text.
- Added SPDX license identifiers and copyright notices to all PHP source files, `assets/styles.css`, and `assets/lightbox.js`.
- Added **Developer** section to `README.md` with developer name (Ariane), website, and repository URL.
- Added **License** section to `README.md` documenting user rights and obligations, a link to the `LICENSE` file, and a third-party component table identifying PhotoSwipe v5 (MIT, CDN-loaded) as a compatible dependency.

### Milestone 5 — Lightbox (PhotoSwipe v5)

- Added optional lightbox support for galleries using thumbnails.
- PhotoSwipe v5 loaded from the jsDelivr CDN — no local files needed.
- `enable_lightbox` config key: activates the lightbox when thumbnails are enabled.
- Keyboard navigation: left/right arrows, Escape to close, Tab for focus cycling within the overlay.
- Touch gestures: swipe and pinch-to-zoom on mobile devices.
- Image captions derived from filenames, displayed at the bottom of the overlay.
- Image position counter (e.g. "3 of 24").
- Open original button: opens the full-size image in a new browser tab.
- Download button: native `<a download>` link, kept current as the user navigates between images.
- `ThumbnailService::resolveDimensions()`: reads original image dimensions via `getimagesize()` for the current page and attaches `pswp_width` / `pswp_height` to the image array. Called only when the lightbox is active.
- `View::lightboxAssetTags()`: emits the PhotoSwipe `<link>` and lightbox `<script>` tags in integration mode, where `View::header()` is not called.
- `View::imageGrid()`: lightbox triggers carry `class="lightbox-trigger"`, `data-pswp-width`, `data-pswp-height`, `data-caption`, and `aria-haspopup="dialog"` when the lightbox is enabled.
- Switched from self-hosted PhotoSwipe to CDN via jsDelivr; static imports used in `assets/lightbox.js`.
- Progressive enhancement: the gallery is fully functional without JavaScript.
- Reduced-motion support via `prefers-reduced-motion` media query.
- New config keys: `enable_lightbox`, `lightbox_caption_source`, `lightbox_show_counter`, `lightbox_keyboard_nav`, `lightbox_touch_gestures`.

### Additional Features

- `site_description` config key: optional HTML string displayed on the home page between the site title and the category list.
- `View::description()`: renders the home-page description inside `.site-description`.
- Integration mode: `integration_mode`, `head_include`, `foot_include`, and `title_var` config keys allow Archivio to be embedded inside an existing site layout.
- `heading_level` config key: controls the HTML heading level used for category and subcategory titles.
- `index.php` refactored: all content collected into `$content` and `$pageTitle` before any output is produced; render step at the end chooses between standalone and integration layouts.
- Inline structural CSS injected in integration mode; visual styling left entirely to the host site's stylesheet to prevent cascade conflicts.
