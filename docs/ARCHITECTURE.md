# Architecture

## Files

```
/
├── index.php                 ← request handling and page assembly
├── thumb.php                 ← on-demand thumbnail endpoint
├── config.php                ← default settings
├── config.local.example.php
├── config.local.php          ← site owner's settings (not in git)
├── version.php
├── includes/
├── assets/
│   ├── styles.css            ← standalone mode styles
│   └── lightbox.js           ← PhotoSwipe initialiser
├── icons/                    ← default content directory
└── docs/
```

`thumbnails/` (user-supplied) and `thumbnail_cache/` (generated, writable) are optional and not shipped.

## Classes

All classes are in `includes/`.

| Class              | Responsibility |
|--------------------|----------------|
| `ConfigService`    | Loading default and local settings. |
| `GalleryService`   | Category and image discovery, sorting, pagination, image counting. |
| `OnDemandThumbnailService` | Request validation and HTTP response for `thumb.php`. |
| `PathService`      | Secure path resolution and path-to-URL conversion. |
| `ThumbnailService` | Thumbnail resolution, rendering, and cache management. |
| `UrlService`       | Query parameter sanitization and URL generation. |
| `View`             | HTML rendering helpers. |

## On-demand thumbnails

`ThumbnailService::resolve()` links each image to `thumb.php?src=<relative path>&v=<mtime>-<settings hash>`. `OnDemandThumbnailService::handle()` returns the status, headers, and body: 404 for a disabled mode or an unservable `src`, 304 for a matching validator, 200 with the original or a rendered thumbnail, or 302 to the original when rendering fails. Both this mode and cached generation render through `ThumbnailService::render()`.
