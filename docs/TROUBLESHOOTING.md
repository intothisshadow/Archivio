# Troubleshooting

Settings mentioned here go in `config.local.php`. A setting you have not listed there uses its default from `config.php`.

---

## My settings are ignored

**Changes in `config.local.php` have no effect.**

1. Check the file is named exactly `config.local.php` and sits next to `config.php`.
2. Check it starts with `<?php` and returns an array (`return [ ... ];`).
3. Look in the PHP error log for a line starting `Archivio: config.local.php ignored`. It gives the reason.

---

## Images are not displaying

**The image files are present but nothing appears in the grid.**

1. Check that the file extension is one of: `.png`, `.gif`, `.jpg`, `.jpeg`, `.webp`, `.avif`.
2. Confirm `content_url` in `config.local.php` matches the URL path from which images are actually served. For example, if your images are reachable at `https://example.com/icons/Category/image.png`, the value should be `icons`.
3. Verify that the web server has read permission on the `icons/` directory and its contents.

---

## No categories appear on the home page

**The home page shows the "No categories found" message.**

1. Confirm that `content_dir` in `config.local.php` points to the correct absolute path.
2. Check that the directory contains at least one subdirectory (categories must be directories, not loose files at the root level).
3. Verify the web server process has read permission on the content directory.

---

## A category shows a "Category not found" error

**The URL contains a valid category name but the page returns an error.**

1. Make sure the directory name in the URL matches the actual directory name on disk exactly, including capitalisation.
2. Check that the directory is not hidden (names beginning with `.` are ignored).
3. Confirm the directory is inside the configured `content_dir` and has not been removed or renamed.

---

## Subcategories are not appearing

**Second-level directories are not listed on the category page.**

1. Confirm `enable_subcategories` is set to `true` in `config.local.php`.
2. Check that the subdirectories are inside the category directory, not alongside it.
3. Verify that the subdirectory names do not begin with `.`.

---

## Image counts are wrong or missing

**The count next to a category name is 0 or not shown.**

1. Check `show_image_counts` is `true` in `config.local.php`.
2. Image counts include only files with supported extensions. Files with other extensions are not counted.
3. Counts always include images in all subfolders, so a count can be higher than the number of images shown on the folder's own page.

---

## PHP warnings or notices appear on the page

**Warning or notice messages are printed above the HTML.**

1. Ensure PHP 8.2 or later is in use.
2. Verify the `fileinfo` extension is enabled (`php -m | grep fileinfo`).
3. Check that `content_dir` resolves to a real, readable directory.

---

## Pages load slowly with large galleries

**Navigating to a category with thousands of images is noticeably slow.**

1. Enable `enable_pagination` in `config.local.php` and reduce `items_per_page` to 30–60.
2. Enable `enable_lazy_loading` so off-screen images are deferred by the browser.
3. Consider enabling `show_image_counts` only when necessary, since counting recursive images in large galleries requires scanning every subdirectory.

---

## Directory traversal or invalid category errors on valid URLs

**A URL with a legitimate category name produces an error page.**

1. Check that `content_dir` resolves correctly with `realpath()` — symlinks are followed but the resolved path must match the directory you intend.
2. Hidden folders (names beginning with `.`), folder names containing a backslash, thumbnail folders, and symlinks that lead outside `content_dir` cannot be opened.

---

## Thumbnail generation is not working

**`enable_thumbnail_generation` is true but thumbnails are not being created.**

1. Check which image library is available: run `php -m | grep -E 'gd|imagick'` on the server. Archivio requires either the GD or Imagick extension. If neither is listed, thumbnail generation is silently disabled.
2. Verify that the `thumbnail_cache_dir` directory exists and is writable by the web server process. Create it manually if necessary: `mkdir thumbnail_cache && chmod 755 thumbnail_cache`.
3. Confirm `thumbnail_cache_url` is set to the correct URL path so the browser can load the cached files.
4. If GD is available but WebP output is not working, check that GD was compiled with WebP support: `php -r "print_r(gd_info());"` — look for `WebP Support => true`.
5. If AVIF output is not working, check that GD was compiled with AVIF support (`AVIF Support => true` in `gd_info()`) or that Imagick was built with libheif.

---

## On-demand thumbnails are broken or full size

**`enable_on_demand_thumbnails` is true but thumbnails do not appear as expected.**

1. If every thumbnail is broken, confirm `thumb.php` is uploaded and that `thumbnail_endpoint_url` points to it.
2. If full-size originals are shown instead, check that GD or Imagick is installed and supports your `thumbnail_format`. Look in the PHP error log for lines starting `Archivio thumbnail:`.
3. If only some large images are broken, they may need more memory than PHP's `memory_limit` allows.

---

## Thumbnail cache directory appears as a category

**The `thumbnail_cache/` or `thumbnails/` folder shows up in the category list.**

This happens when a thumbnail directory is placed inside the `icons/` content directory. Archivio automatically excludes configured thumbnail directories from category discovery using `realpath()` comparison, but this requires the directory to exist on disk.

1. Create the thumbnail directory before the first page load so `realpath()` can resolve it.
2. Alternatively, store thumbnail directories outside the `icons/` folder (recommended).

---

## User-supplied thumbnails are not found

**Thumbnails exist in the thumbnail directory but the original images are shown instead.**

1. Confirm `enable_user_thumbnails` is `true` in `config.local.php`.
2. Verify the thumbnail directory structure exactly mirrors `icons/`. For example, if the original is at `icons/TV_Shows/Character_A/image01.jpg`, the thumbnail must be at `thumbnails/TV_Shows/Character_A/image01.jpg` (or `.webp`, `.png`, etc.).
3. Check that `user_thumbnail_url` matches the URL path from which the thumbnail files are actually served.
4. Confirm the web server has read permission on the thumbnail directory.

---

## Thumbnails link to the original image but the link opens the thumbnail

**Clicking a thumbnail opens the same small image rather than the full-size original.**

1. Confirm `thumbnail_cache_url` and `content_url` point to different URL paths — both must be correct for links to resolve properly.
2. If using user-supplied thumbnails, verify `user_thumbnail_url` differs from `content_url`.

------

## Troubleshooting the lightbox

**Lightbox does not open.** 

1. Confirm your site can reach the jsDelivr CDN (`cdn.jsdelivr.net`) and that your browser supports ES modules (all modern browsers do).

**No thumbnails, no lightbox.** 

1. The lightbox only activates when at least one thumbnail source is enabled (`enable_user_thumbnails`, `enable_thumbnail_generation` or `enable_on_demand_thumbnails`).

**Dimensions look wrong briefly on open.** 

1. If `getimagesize()` cannot read a particular image, Archivio passes `0 × 0` and PhotoSwipe determines the size after the image loads. This is a one-time cost per image and only visible for large originals on slow connections.
