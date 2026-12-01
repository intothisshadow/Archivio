# Archivio

**Version:** 1.2.0

A lightweight, file-based PHP gallery for displaying images — icons, avatars, stamps, and buttons at 100 × 100 px, or larger images such as wallpapers, photos, and artwork with optional thumbnail support. No database, no installation wizard, no JavaScript framework.

---

## Requirements

- PHP 8.2, 8.3, 8.4, 8.5, or 8.6
- A web server (Apache, Nginx, Caddy, or PHP's built-in server)
- The `fileinfo` PHP extension (enabled by default in most distributions)
- **For automatic or on-demand thumbnails (optional):** GD or Imagick PHP extension
- **For the lightbox (optional):** an internet connection at page load time (PhotoSwipe loads from jsDelivr CDN)

---

## Installation

1. Upload the contents of the `Archivio/` directory to your web server.
2. Create subdirectories inside `icons/` for each category of images. To use another folder name, set `content_dir` and `content_url` in [your settings](#your-settings).
3. Place image files into the category directories.
4. Open the site in a browser.

No database setup or configuration is required for a default installation. To change settings, see [Your settings](#your-settings).

---

## Updating

1. Upload the new files over the old ones.
2. Do not delete or overwrite your `config.local.php`, `icons/` or thumbnail folders.

**Updating from 1.1.0 or earlier:** updating overwrites `config.php`. Before uploading, copy the settings you changed into a new [`config.local.php`](#your-settings) file. This includes the integration mode settings if you use them: integration mode is now off by default.

---

## Organising Your Images

```
icons/
├── Category_One/
│   ├── image.png
│   └── Subcategory/
│       └── icon.webp
└── Category_Two/
    └── avatar.gif
```

### Content Rules

- **The `icons/` folder structure is mirrored exactly.** Every directory level becomes a navigable folder — first-level directories are categories, and every directory beneath them (subcategories, episode folders, or any depth you like) is browsable the same way. There is no fixed depth limit.
- **Each folder page shows only what is directly inside that folder:** its immediate child folders as clickable cards, and the images placed directly inside it. Images inside a *deeper* folder never appear on a parent folder's page — a folder such as `icons/TV_Shows/Character_A/Season_1/icon.png` only shows up when you browse into `Season_1` itself.
- **Images placed directly** inside any folder (including a category with subfolders) are displayed on that folder's page, below any child-folder cards.
- Setting `enable_subcategories` to `false` disables folder navigation entirely: each top-level category becomes a single flattened page listing every image beneath it, however deeply nested, exactly as in earlier versions.
- Folder names can contain any characters your server allows, such as `.`, `'`, `&` or `ä`. Names containing a backslash cannot be opened.
- Underscores and hyphens in directory and file names are converted to spaces for display.
- Hidden files and directories (names beginning with `.`) are ignored.
- Files with unsupported extensions are ignored.
- Configured thumbnail and cache directories are excluded from discovery automatically.

---

## Supported Image Formats

| Format | Extension |
|--------|-----------|
| PNG    | `.png`    |
| GIF    | `.gif`    |
| JPEG   | `.jpg`, `.jpeg` |
| WebP   | `.webp`   |
| AVIF   | `.avif`   |

---

## Configuration

### Your settings

`config.php` holds the default for every setting and is replaced on each update, so don't edit it. Put your own settings in `config.local.php`, in the same folder:

1. Copy `config.local.example.php` to `config.local.php`.
2. List only the settings you want to change.

```php
<?php

return [
    'site_title'       => 'My Icons',
    'site_description' => 'Free icons. Please credit if you use them.',
];
```

Any setting in the tables below can be used. Settings you leave out keep their defaults, including new settings added by later versions. If `config.local.php` contains an error, Archivio ignores the whole file, uses the defaults and writes the reason to the PHP error log.

### General

| Key                 | Type   | Default               | Description |
|---------------------|--------|-----------------------|-------------|
| `site_title`        | string | `Archivio`            | Text shown in the header and browser tab. |
| `site_description`  | string | `''`                  | Optional description shown on the home page, between the title and the category list. Accepts HTML — links, `<em>`, `<strong>`, `<br>`, multiple `<p>` tags, etc. Leave empty to show nothing. |
| `content_dir`       | string | `__DIR__.'/icons'`    | Absolute filesystem path to the image root. |
| `content_url`       | string | `icons`               | URL path to the image root, relative to the site root. |

### Display

| Key              | Type | Default | Description |
|------------------|------|---------|-------------|
| `items_per_page` | int  | `60`    | Images shown per page when pagination is enabled. |
| `thumbnail_size` | int  | `100`   | CSS pixel size applied to each image cell. Increase this when using thumbnail generation (e.g. `200`). |
| `heading_level`  | int  | `1`     | HTML heading level (`1`–`6`) for category and subcategory titles. Use `1` in standalone mode; use `2` when embedding inside a layout that already uses `<h1>` for the site name. |

### Sorting

| Key             | Type   | Default | Description |
|-----------------|--------|---------|-------------|
| `default_sort`  | string | `name`  | Default sort field: `name` or `date`. |
| `default_order` | string | `asc`   | Default sort direction: `asc` or `desc`. |

### Features

| Key                    | Type | Default | Description |
|------------------------|------|---------|-------------|
| `enable_pagination`    | bool | `true`  | Set `false` to show all images on one page. |
| `enable_subcategories` | bool | `true`  | Set `false` to turn off folder navigation: each category becomes one page listing every image beneath it. |
| `show_image_counts`    | bool | `true`  | Show the number of images next to each category name. |
| `enable_lazy_loading`  | bool | `true`  | Add `loading="lazy"` to images. |

### Thumbnails — user-supplied

Serve pre-generated thumbnails placed by the user alongside original images.

| Key                      | Type   | Default                    | Description |
|--------------------------|--------|----------------------------|-------------|
| `enable_user_thumbnails` | bool   | `false`                    | Set `true` to serve thumbnails from `user_thumbnail_dir`. |
| `user_thumbnail_dir`     | string | `__DIR__.'/thumbnails'`    | Absolute filesystem path to the user-supplied thumbnail directory. Must mirror the `icons/` directory structure. |
| `user_thumbnail_url`     | string | `thumbnails`               | URL path to the thumbnail directory, relative to the site root. Must be publicly accessible. |

**Priority:** user-supplied thumbnails take priority over generated thumbnails. When a user-supplied thumbnail is found, generated thumbnails are not consulted for that image.

**Alternative extensions:** thumbnails may use a different file extension from the original (for example, a `.jpg` original can have a `.webp` thumbnail). Archivio tries the original extension first, then falls back to each other supported extension.

### Thumbnails — automatic generation

Generate thumbnails automatically on first request using GD or Imagick.

| Key                           | Type   | Default                        | Description |
|-------------------------------|--------|--------------------------------|-------------|
| `enable_thumbnail_generation` | bool   | `false`                        | Set `true` to generate thumbnails automatically. Requires GD or Imagick. |
| `thumbnail_cache_dir`         | string | `__DIR__.'/thumbnail_cache'`   | Absolute filesystem path to the cache directory. Must be writable by the web server. |
| `thumbnail_cache_url`         | string | `thumbnail_cache`              | URL path to the cache directory, relative to the site root. Must be publicly accessible. |
| `thumbnail_width`             | int    | `200`                          | Maximum thumbnail width in pixels. Images narrower than this are not upscaled. |
| `thumbnail_height`            | int    | `200`                          | Maximum thumbnail height in pixels. Images shorter than this are not upscaled. |
| `thumbnail_quality`           | int    | `85`                           | Output quality for JPEG, WebP, and AVIF (0–100). For PNG, mapped inversely to compression level. |
| `thumbnail_format`            | string | `source`                       | Output format: `source` (preserve original), `webp`, `jpeg`, `png`, or `avif`. |

**Thumbnail priority order:** user-supplied → on demand or generated → original image (fallback).

**Regeneration:** generated thumbnails are automatically regenerated when the modification time of the source image is newer than the cached thumbnail.

**Upscaling:** images smaller than the configured dimensions are never enlarged.

**Collision safety:** cache filenames include the original file extension (e.g. `photo.jpg` → `photo_jpg.webp`) so that two source files sharing a base name but differing in extension produce distinct cache files.

**Library detection:** Archivio prefers Imagick over GD when both are available. If neither extension is installed, generation is silently disabled and original images are displayed instead.

#### Recommended directory permissions

```bash
mkdir thumbnail_cache
chmod 755 thumbnail_cache
```

The web server process (e.g. `www-data`) needs write access to this directory. Generated subdirectories are created automatically with mode `0755`.

### Thumbnails — on demand

Create thumbnails when the browser asks for them, without storing any thumbnail files. This saves disk space and file count on large galleries.

| Key                            | Type   | Default     | Description |
|--------------------------------|--------|-------------|-------------|
| `enable_on_demand_thumbnails`  | bool   | `false`     | Set `true` to create thumbnails on request. Requires GD or Imagick. |
| `thumbnail_endpoint_url`       | string | `thumb.php` | URL of `thumb.php`, if it is not reachable next to your gallery page. |
| `thumbnail_browser_cache_days` | int    | `30`        | How many days browsers may cache a thumbnail. |

Size, quality and format come from `thumbnail_width`, `thumbnail_height`, `thumbnail_quality` and `thumbnail_format` above. While this mode is on, it replaces `enable_thumbnail_generation`: the cache folder is not used, and existing cache files are left where they are. Your own thumbnails (`enable_user_thumbnails`) still come first.

> **Server load:** every thumbnail that is not already cached costs one PHP request and one resize — up to 60 per page by default. Browser caching only helps returning visitors. For large or busy galleries, put a CDN or server cache in front of the site, or use cached generation instead.

Images already small enough, which need no format change, are sent unchanged. If a thumbnail cannot be created, the original image is shown. Animated images that are resized may lose their animation.

### Integration Mode

| Key               | Type   | Default      | Description |
|-------------------|--------|--------------|-------------|
| `integration_mode` | bool  | `false`      | Set `true` to use your own site header and footer instead of the built-in HTML shell. |
| `head_include`    | string | `''`         | Absolute filesystem path to your site's header include file. |
| `foot_include`    | string | `''`         | Absolute filesystem path to your site's footer include file. |
| `title_var`       | string | `'pageTitle'`| The PHP variable name your header include expects for the page title. Set to `''` to skip. |

---

## Lightbox

The lightbox uses **PhotoSwipe v5**, loaded from the jsDelivr CDN. No local files to install or manage.

### Enabling the lightbox

1. Enable thumbnails (user-supplied, generated or on demand — see the Thumbnails section).
2. Set `enable_lightbox => true` in `config.local.php`.

### Lightbox configuration

| Key                       | Type   | Default      | Description |
|---------------------------|--------|--------------|-------------|
| `enable_lightbox`         | bool   | `false`      | Set `true` to enable the lightbox. Has no effect when thumbnails are disabled. |
| `lightbox_caption_source` | string | `'filename'` | Caption source: `'filename'` derives captions from image filenames. Set to `''` to disable captions. |
| `lightbox_show_counter`   | bool   | `true`       | Show an image position counter (e.g. “3 of 24”). |
| `lightbox_keyboard_nav`   | bool   | `true`       | Enable keyboard navigation: ← / → arrows move between images, Escape closes. |
| `lightbox_touch_gestures` | bool   | `true`       | Enable swipe and pinch gestures on touch devices. |

### Keyboard shortcuts

| Key       | Action |
|-----------|--------|
| ← / →    | Previous / next image |
| Escape    | Close lightbox |
| Tab       | Cycle focus within the lightbox |

### Lightbox in integration mode

When `integration_mode` is `true`, Archivio outputs the PhotoSwipe `<link>` and
`<script>` tags directly into the page body (valid HTML5) when the lightbox is
active. No changes to your header or footer include files are needed.

### Progressive enhancement

The gallery is fully functional without JavaScript. When the lightbox is enabled
but JavaScript is unavailable, thumbnail links navigate directly to the
full-size original image in the browser.

### Keeping the content directory outside the web root

To store images outside the web root, set `content_dir` to an absolute path and add a rewrite rule (or symlink) so the images remain accessible via the URL in `content_url`.

---

## Thumbnails

### User-supplied thumbnail workflow

1. Enable user thumbnails in `config.local.php`:

```php
'enable_user_thumbnails' => true,
'user_thumbnail_dir'     => __DIR__ . '/thumbnails',
'user_thumbnail_url'     => 'thumbnails',
```

2. Create the `thumbnails/` directory, mirroring the `icons/` structure:

```
icons/
└── TV_Shows/
    └── Character_A/
        └── image01.jpg

thumbnails/
└── TV_Shows/
    └── Character_A/
        └── image01.webp    ← same name, may use a different extension
```

3. In the gallery grid, each thumbnail links to the full-size original in `icons/`.

### Automatic thumbnail generation workflow

1. Enable generation in `config.local.php`:

```php
'enable_thumbnail_generation' => true,
'thumbnail_cache_dir'         => __DIR__ . '/thumbnail_cache',
'thumbnail_cache_url'         => 'thumbnail_cache',
'thumbnail_width'             => 300,
'thumbnail_height'            => 300,
'thumbnail_quality'           => 85,
'thumbnail_format'            => 'webp',
'thumbnail_size'              => 300,   // CSS display size to match
```

2. Create the cache directory and make it writable:

```bash
mkdir thumbnail_cache
chmod 755 thumbnail_cache
```

3. Browse to any category page. Thumbnails are generated on first view and cached for subsequent requests.

### On-demand thumbnail workflow

1. Make sure `thumb.php` is uploaded next to `index.php`.
2. Enable the mode in `config.local.php`:

```php
'enable_on_demand_thumbnails' => true,
'thumbnail_width'             => 200,
'thumbnail_height'            => 200,
'thumbnail_size'              => 200,   // CSS display size to match
```

No folders or write permissions are needed.

### Checking server support

```bash
# Check for GD
php -m | grep gd
php -r "print_r(gd_info());"   # shows WebP/AVIF support flags

# Check for Imagick
php -m | grep imagick
php -r "print_r(Imagick::queryFormats());"   # lists supported formats
```

---

## Integration Mode

Integration mode lets you embed Archivio inside an existing site layout — such as a fanlisting or personal site — so the gallery uses your own header and footer instead of its built-in HTML shell.

### How it works

When `integration_mode` is `true`, `index.php` skips `View::header()` and `View::footer()` entirely. Instead it:

1. Sets the page title variable (e.g. `$pageTitle`) before including your header file.
2. Outputs the gallery content.
3. Includes your footer file.

### Setup

**1. Enable integration mode in `config.local.php`:**

```php
'integration_mode' => true,
'head_include'     => __DIR__ . '/../skinnerhead.php',
'foot_include'     => __DIR__ . '/../skinnerfoot.php',
'title_var'        => 'pageTitle',
'heading_level'    => 2,
```

**2. No stylesheet setup needed.**

In integration mode, Archivio automatically injects a minimal inline `<style>` block containing only the structural rules the grid requires (the `--thumb-size` custom property and `.image-grid` / `.image-item` layout rules). Visual styling — colours, borders, hover effects — is left entirely to your site's own stylesheet.

Do not link `assets/styles.css` in your header; it is intended for standalone mode only and would conflict with your site's styles.

**3. All output sits inside a `.archivio-gallery` wrapper.**

Everything Archivio renders in integration mode — heading, breadcrumb, sort controls, image grid, pagination, and any empty/error message — is wrapped in a single `<div class="archivio-gallery">`. This keeps Archivio's markup from ever landing as a bare direct child of your page's own layout element (e.g. `<main>`), which matters if your site's stylesheet uses structural selectors like `main > p:first-of-type` for decorative effects (drop caps, etc.) that could otherwise catch Archivio's own paragraphs by accident. You can also use `.archivio-gallery` as a scoping hook for your own CSS if you want rules that apply only to gallery pages.

**Example header include pattern (`skinnerhead.php`):**

```php
<?php
// $pageTitle is set by Archivio before this file is included.
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?php echo htmlspecialchars($pageTitle ?? 'My Site'); ?></title>
<link rel="stylesheet" href="/layout/style.css">
</head>
<body>
<div id="wrapper">
```

**Example footer include (`skinnerfoot.php`):**

```php
</div><!-- /wrapper -->
</body>
</html>
```

---

## Customising the Appearance

Archivio outputs a small, stable set of CSS class names on every element it renders. In integration mode, your site stylesheet is in full control — Archivio adds no visual styles of its own beyond the grid layout. In standalone mode, you can override anything in `assets/styles.css`.

The classes are listed below, grouped by component.

### Image grid

```css
/* Grid container */
.image-grid { }

/* Each image cell */
.image-item { }
.image-item figure { }
.image-item img { }

/* Thumbnail link (shown when thumbnails are enabled) */
.image-item a { }

/* Thumbnail link when the lightbox is also enabled */
a.lightbox-trigger { }
```

The grid uses CSS custom properties for its core dimensions. Override them on `:root` (or any ancestor) to change cell size and gap without touching the layout rules:

```css
:root {
    --thumb-size: 100px; /* must match thumbnail_size in config.php */
    --gap: 0.5rem;
}
```

### Breadcrumb

```css
.breadcrumb { }                       /* <nav> wrapper */
.breadcrumb ol { }
.breadcrumb li { }
.breadcrumb li + li::before { }       /* separator — default: "›" */
.breadcrumb a { }                     /* links to parent categories */
.breadcrumb [aria-current="page"] { } /* current page label (not a link) */
```

### Sort controls

```css
.sort-controls { }  /* wrapper */
.sort-label { }     /* the static "Sort:" label */
.sort-btn { }       /* Name / Date toggle links */
.sort-btn.active { }/* currently selected sort */
```

### Pagination

```css
.pagination { }             /* <nav> wrapper */
.pagination-btn { }         /* Previous / Next buttons */
.pagination-page { }        /* numbered page links */
.pagination-page.current { }/* active page (<span>, not a link) */
.pagination-ellipsis { }    /* … between page groups */
```

### Category and subcategory lists

```css
/* Home page */
.site-description { } /* wraps site_description */
.category-list { }
.category-list li { }
.category-list a { }

/* Child folder section on a folder page */
.subcategory-section { }
.subcategory-list { }
.subcategory-list li { }
.subcategory-list a { }

/* Image count label — shared by both lists */
.count { }  /* e.g. "(24 images)" */
```

### Feedback messages

```css
.empty-message { } /* "No images found in this category." */
.error-message { } /* "Category not found.", etc. */
```

### Integration mode only

This class is only present when `integration_mode` is `true`.

```css
.archivio-gallery { } /* wraps all gallery output — heading, breadcrumb, sort
                         controls, grid, pagination, empty/error messages */
```

### Standalone mode only

These classes are only present when `integration_mode` is `false`.

```css
.site-header { }
.site-title { }  /* the <a> wrapping the site name */
.content { }     /* the <main> element */
```

### Integration mode example

A typical skin stylesheet entry to style the image cells:

```css
.image-item figure {
    background: #1a1a2e;
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 4px;
    transition: border-color 0.2s;
}

.image-item figure:hover {
    border-color: rgba(255, 255, 255, 0.4);
}

.breadcrumb a {
    color: #a0c4ff;
    text-decoration: none;
}

.sort-btn.active {
    font-weight: bold;
    color: #ffd166;
}

.pagination-page.current {
    font-weight: bold;
    color: #ffd166;
}

.count {
    color: #888;
    font-size: 0.85em;
}
```

---

## URL Structure

The current folder is addressed with a repeatable `path[]` query parameter —
one entry per directory level, from the content root down to the folder
being viewed. This lets navigation go as deep as your `icons/` structure
does, mirroring it exactly.

| URL | Page |
|-----|------|
| `?` | Home — category list |
| `?path[]=TV_Shows` | Category page (its own images, plus its child folders as cards) |
| `?path[]=TV_Shows&path[]=Futurama` | Subcategory page |
| `?path[]=TV_Shows&path[]=Futurama&path[]=Season_1` | A folder nested two levels deep — works at any depth |
| `?path[]=TV_Shows&page=3` | Paginated folder page |
| `?path[]=TV_Shows&sort=date&order=desc` | Sorted folder page |

**Legacy links:** `?category=TV_Shows&subcategory=Futurama` (the URL scheme
used before folder-mirrored navigation was introduced) still resolves
correctly, so existing bookmarks and external links keep working. All links
rendered by Archivio itself use the `path[]` format going forward.

---

## Running Locally

```bash
cd Archivio/
php -S localhost:8080
```

Then open `http://localhost:8080/` in a browser.

---

## More Documentation

- [Troubleshooting](docs/TROUBLESHOOTING.md)
- [Changelog](docs/CHANGELOG.md)
- [Architecture](docs/ARCHITECTURE.md) (for developers)

---

## Developer

Archivio is developed by **Ariane**.

| | |
|---|---|
| Website | <https://coding.unloved-heart.net/scripts/archivio> |
| Repository | <https://github.com/intothisshadow/Archivio> |

---

## License

Archivio is free software, released under the **GNU General Public License v3.0 only** (`GPL-3.0-only`).

### Your rights

- **Use** — run Archivio for any purpose.
- **Study** — read and learn from the source code.
- **Share** — redistribute copies to others.
- **Modify** — adapt the code to suit your needs.

### Your obligations when distributing

- Provide the complete corresponding source code (or a written offer to do so).
- Preserve all existing copyright notices and license headers.
- Distribute any modified versions under the same GPL-3.0 terms.
- Include a copy of the `LICENSE.md` file with every distribution.

The full license text is in the [`LICENSE.md`](LICENSE.md) file at the root of the repository, and online at <https://www.gnu.org/licenses/gpl-3.0.html>.

### Third-party components

| Component | License | How it is used |
|-----------|---------|----------------|
| [PhotoSwipe v5](https://photoswipe.com/) | MIT | Optional lightbox feature. Loaded at runtime from the jsDelivr CDN — no PhotoSwipe source files are bundled with Archivio. |

The MIT license is compatible with GPL-3.0. PhotoSwipe is only loaded when the lightbox feature is enabled and only at page-load time in the visitor's browser; it is not distributed as part of Archivio itself.

---

## Security Notes

- All `$_GET` parameters are validated before use. Hidden folders and thumbnail folders cannot be opened by URL.
- All filesystem paths are validated against the configured content directory using `realpath()`.
- Directory traversal sequences in query parameters are rejected.
- All HTML output is escaped with `htmlspecialchars()`.
- Image URLs are percent-encoded.
- Hidden files and unsupported file types are silently ignored.
- Filenames are validated for embedded dangerous extensions in every dot-separated segment: patterns such as `shell.php.jpg` and `image.phtml.png` are rejected regardless of the final extension.
- MIME types are verified against an allowlist of image types during file discovery; files whose content does not match an allowed image MIME type are silently skipped.
- Filesystem paths are never exposed in error messages shown to users.
- Thumbnail cache paths are derived from validated relative paths; they cannot escape the configured cache directory.
- `thumb.php` only serves images inside the content directory, and takes size, quality and format from your settings, never from the URL.
