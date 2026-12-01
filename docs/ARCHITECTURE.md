# Architecture

## Files

```
/
├── index.php                 ← request handling and page assembly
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
| `PathService`      | Secure path resolution and path-to-URL conversion. |
| `ThumbnailService` | Thumbnail resolution, automatic generation, and cache management. |
| `UrlService`       | Query parameter sanitization and URL generation. |
| `View`             | HTML rendering helpers. |
