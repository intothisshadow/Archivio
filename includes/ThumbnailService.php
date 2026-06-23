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
 * Thumbnail resolution, generation, and caching.
 *
 * Priority order (when multiple sources are enabled):
 *   1. User-supplied thumbnails  (enable_user_thumbnails = true)
 *   2. Generated thumbnails      (enable_thumbnail_generation = true)
 *   3. Original image            (fallback — always available)
 */
class ThumbnailService
{
    /** @var string[] */
    private static array $allowedExtensions = ['png', 'gif', 'jpg', 'jpeg', 'webp', 'avif'];

    // -------------------------------------------------------------------------
    // Public API
    // -------------------------------------------------------------------------

    /**
     * Resolve thumbnail info for a single image.
     * Returns the image array extended with a 'thumb_url' key.
     * When thumb_url equals url, the image is its own thumbnail (no separate
     * thumbnail was found or generated).
     *
     * @param array{path: string, url: string, name: string, file: string, ext: string, mtime: int} $image
     * @param array<string, mixed> $config
     * @return array{path: string, url: string, name: string, file: string, ext: string, mtime: int, thumb_url: string}
     */
    public static function resolve(array $image, array $config, string $contentDir): array
    {
        // User-supplied thumbnails take priority
        if ((bool) ($config['enable_user_thumbnails'] ?? false)) {
            $thumbUrl = self::findUserThumbnail($image, $config, $contentDir);

            if ($thumbUrl !== null) {
                $image['thumb_url'] = $thumbUrl;
                return $image;
            }
        }

        // Automatic generation as second option
        if ((bool) ($config['enable_thumbnail_generation'] ?? false)) {
            $thumbUrl = self::getOrGenerateThumbnail($image, $config, $contentDir);

            if ($thumbUrl !== null) {
                $image['thumb_url'] = $thumbUrl;
                return $image;
            }
        }

        // Fallback: the original image serves as its own thumbnail
        $image['thumb_url'] = $image['url'];
        return $image;
    }

    /**
     * Resolve thumbnails for an array of images.
     * Only the images passed in are processed — call this after pagination
     * so that generation work is limited to the current page.
     *
     * @param array<int, array{path: string, url: string, name: string, file: string, ext: string, mtime: int}> $images
     * @param array<string, mixed> $config
     * @return array<int, array{path: string, url: string, name: string, file: string, ext: string, mtime: int, thumb_url: string}>
     */
    public static function resolveAll(array $images, array $config, string $contentDir): array
    {
        foreach ($images as &$image) {
            $image = self::resolve($image, $config, $contentDir);
        }
        unset($image);

        return $images;
    }

    /**
     * Return true when at least one thumbnail source is enabled in config.
     *
     * @param array<string, mixed> $config
     */
    public static function isEnabled(array $config): bool
    {
        return (bool) ($config['enable_user_thumbnails'] ?? false)
            || (bool) ($config['enable_thumbnail_generation'] ?? false);
    }

    /**
     * Detect the best available image library on this server.
     * Returns 'imagick', 'gd', or 'none'.
     */
    public static function detectLibrary(): string
    {
        if (extension_loaded('imagick') && class_exists('Imagick')) {
            return 'imagick';
        }

        if (extension_loaded('gd') && function_exists('imagecreatetruecolor')) {
            return 'gd';
        }

        return 'none';
    }

    /**
     * Add the original image dimensions to each image entry for use with
     * PhotoSwipe's data-pswp-width / data-pswp-height attributes.
     *
     * Only called when the lightbox is enabled. Falls back to 0 × 0 when
     * dimensions cannot be read; PhotoSwipe then determines the size from the
     * loaded image's naturalWidth / naturalHeight.
     *
     * @param array<int, array{path: string, url: string, name: string, file: string, ext: string, mtime: int, thumb_url?: string}> $images
     * @return array<int, array{path: string, url: string, name: string, file: string, ext: string, mtime: int, thumb_url?: string, pswp_width: int, pswp_height: int}>
     */
    public static function resolveDimensions(array $images): array
    {
        foreach ($images as &$image) {
            $size = is_readable($image['path']) ? getimagesize($image['path']) : false;

            $image['pswp_width']  = is_array($size) ? (int) $size[0] : 0;
            $image['pswp_height'] = is_array($size) ? (int) $size[1] : 0;
        }
        unset($image);

        return $images;
    }

    /**
     * Collect the real filesystem paths of any configured thumbnail directories
     * so they can be excluded from category and image discovery.
     *
     * @param array<string, mixed> $config
     * @return string[]
     */
    public static function excludedRealPaths(array $config): array
    {
        $paths = [];

        foreach (['user_thumbnail_dir', 'thumbnail_cache_dir'] as $key) {
            $dir = (string) ($config[$key] ?? '');

            if ($dir === '') {
                continue;
            }

            $real = realpath($dir);

            if ($real !== false) {
                $paths[] = $real;
            }
        }

        return $paths;
    }

    // -------------------------------------------------------------------------
    // User-supplied thumbnails
    // -------------------------------------------------------------------------

    /**
     * Search the user thumbnail directory for a thumbnail matching $image.
     * Tries the exact filename first, then falls back to alternative extensions.
     * Returns the thumbnail URL or null when not found.
     *
     * @param array{path: string, url: string, name: string, file: string, ext: string, mtime: int} $image
     * @param array<string, mixed> $config
     */
    private static function findUserThumbnail(array $image, array $config, string $contentDir): ?string
    {
        $thumbDir = rtrim((string) ($config['user_thumbnail_dir'] ?? ''), DIRECTORY_SEPARATOR);
        $thumbUrl = rtrim((string) ($config['user_thumbnail_url'] ?? ''), '/');

        if ($thumbDir === '' || !is_dir($thumbDir)) {
            return null;
        }

        // Relative path of the source image inside the content directory
        $relPath = ltrim(
            substr($image['path'], strlen(rtrim($contentDir, DIRECTORY_SEPARATOR))),
            DIRECTORY_SEPARATOR
        );

        $relDir = pathinfo($relPath, PATHINFO_DIRNAME);
        $base   = pathinfo($relPath, PATHINFO_FILENAME);

        // Directory prefix for building alternative paths
        $subDir = ($relDir !== '' && $relDir !== '.') ? $relDir . DIRECTORY_SEPARATOR : '';

        // 1. Exact filename match (same extension as original)
        $exactPath = $thumbDir . DIRECTORY_SEPARATOR . $relPath;

        if (is_file($exactPath)) {
            return self::buildUrl($thumbUrl, $relPath);
        }

        // 2. Alternative extension (e.g. original is .jpg, thumbnail is .webp)
        foreach (self::$allowedExtensions as $ext) {
            if ($ext === $image['ext']) {
                continue;
            }

            $altRel  = $subDir . $base . '.' . $ext;
            $altPath = $thumbDir . DIRECTORY_SEPARATOR . $altRel;

            if (is_file($altPath)) {
                return self::buildUrl($thumbUrl, $altRel);
            }
        }

        return null;
    }

    // -------------------------------------------------------------------------
    // Automatic thumbnail generation
    // -------------------------------------------------------------------------

    /**
     * Return the URL of a cached thumbnail, generating it when necessary.
     * Returns null when generation is unavailable or fails.
     *
     * @param array{path: string, url: string, name: string, file: string, ext: string, mtime: int} $image
     * @param array<string, mixed> $config
     */
    private static function getOrGenerateThumbnail(array $image, array $config, string $contentDir): ?string
    {
        $cacheDir = rtrim((string) ($config['thumbnail_cache_dir'] ?? ''), DIRECTORY_SEPARATOR);
        $cacheUrl = rtrim((string) ($config['thumbnail_cache_url'] ?? ''), '/');

        if ($cacheDir === '') {
            return null;
        }

        $library = self::detectLibrary();

        if ($library === 'none') {
            return null;
        }

        // Relative path of the source within the content directory
        $relPath = ltrim(
            substr($image['path'], strlen(rtrim($contentDir, DIRECTORY_SEPARATOR))),
            DIRECTORY_SEPARATOR
        );

        $relDir  = pathinfo($relPath, PATHINFO_DIRNAME);
        $base    = pathinfo($relPath, PATHINFO_FILENAME);
        $origExt = $image['ext'];

        // Output extension based on configured format
        $format    = strtolower((string) ($config['thumbnail_format'] ?? 'source'));
        $outputExt = self::resolveOutputExtension($format, $origExt);

        // Cache filename encodes the original extension to prevent collisions
        // when two source files share a base name but differ in extension.
        // e.g. photo.jpg and photo.png both needing photo.webp → use:
        //      photo_jpg.webp  and  photo_png.webp
        $subDir    = ($relDir !== '' && $relDir !== '.') ? $relDir . DIRECTORY_SEPARATOR : '';
        $cacheName = $base . '_' . $origExt . '.' . $outputExt;
        $cacheRel  = $subDir . $cacheName;
        $cachePath = $cacheDir . DIRECTORY_SEPARATOR . $cacheRel;

        // Skip generation when the cache is current
        if (!self::needsRegeneration($image['path'], $cachePath, $image['mtime'])) {
            return self::buildUrl($cacheUrl, $cacheRel);
        }

        // Ensure the cache subdirectory exists
        $cacheSubDir = dirname($cachePath);

        if (!is_dir($cacheSubDir) && !mkdir($cacheSubDir, 0755, true)) {
            return null;
        }

        // Configured dimensions and quality
        $width   = max(1, (int) ($config['thumbnail_width']   ?? 200));
        $height  = max(1, (int) ($config['thumbnail_height']  ?? 200));
        $quality = min(100, max(0, (int) ($config['thumbnail_quality'] ?? 85)));

        $generated = ($library === 'imagick')
            ? self::generateWithImagick($image['path'], $cachePath, $width, $height, $outputExt, $quality)
            : self::generateWithGd($image['path'], $cachePath, $width, $height, $origExt, $outputExt, $quality);

        if (!$generated) {
            return null;
        }

        return self::buildUrl($cacheUrl, $cacheRel);
    }

    /**
     * Return true when the cache file is absent or older than the source image.
     */
    private static function needsRegeneration(string $sourcePath, string $cachePath, int $sourceMtime): bool
    {
        if (!is_file($cachePath)) {
            return true;
        }

        $cacheMtime = filemtime($cachePath);

        return $cacheMtime === false || $cacheMtime < $sourceMtime;
    }

    /**
     * Resolve the output file extension from the configured format name.
     */
    private static function resolveOutputExtension(string $format, string $sourceExt): string
    {
        return match ($format) {
            'webp'        => 'webp',
            'jpeg', 'jpg' => 'jpg',
            'png'         => 'png',
            'avif'        => 'avif',
            default       => ($sourceExt === 'jpeg') ? 'jpg' : $sourceExt,
        };
    }

    // -------------------------------------------------------------------------
    // Imagick generation
    // -------------------------------------------------------------------------

    /**
     * Generate a thumbnail using the Imagick extension.
     */
    private static function generateWithImagick(
        string $sourcePath,
        string $cachePath,
        int    $maxWidth,
        int    $maxHeight,
        string $outputExt,
        int    $quality
    ): bool {
        try {
            $im = new Imagick($sourcePath);

            $srcW = $im->getImageWidth();
            $srcH = $im->getImageHeight();

            if ($srcW > $maxWidth || $srcH > $maxHeight) {
                [$targetW, $targetH] = self::fitDimensions($srcW, $srcH, $maxWidth, $maxHeight);
                $im->thumbnailImage($targetW, $targetH, false);
            }

            $im->setImageFormat(self::imagickFormat($outputExt));

            if (in_array($outputExt, ['jpg', 'jpeg', 'webp', 'avif'], true)) {
                $im->setImageCompressionQuality($quality);
            }

            $result = $im->writeImage($cachePath);
            $im->destroy();

            return $result;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Map a file extension to an Imagick format identifier.
     */
    private static function imagickFormat(string $ext): string
    {
        return match ($ext) {
            'jpg', 'jpeg' => 'JPEG',
            'gif'         => 'GIF',
            'webp'        => 'WEBP',
            'avif'        => 'AVIF',
            default       => 'PNG',
        };
    }

    // -------------------------------------------------------------------------
    // GD generation
    // -------------------------------------------------------------------------

    /**
     * Generate a thumbnail using the GD extension.
     */
    private static function generateWithGd(
        string $sourcePath,
        string $cachePath,
        int    $maxWidth,
        int    $maxHeight,
        string $sourceExt,
        string $outputExt,
        int    $quality
    ): bool {
        $src = self::gdLoad($sourcePath, $sourceExt);

        if ($src === null) {
            return false;
        }

        $srcW = imagesx($src);
        $srcH = imagesy($src);

        if ($srcW > $maxWidth || $srcH > $maxHeight) {
            [$targetW, $targetH] = self::fitDimensions($srcW, $srcH, $maxWidth, $maxHeight);
        } else {
            $targetW = $srcW;
            $targetH = $srcH;
        }

        $dst = imagecreatetruecolor($targetW, $targetH);

        if ($dst === false) {
            imagedestroy($src);
            return false;
        }

        self::gdPrepareTransparency($dst, $outputExt);

        $success = imagecopyresampled($dst, $src, 0, 0, 0, 0, $targetW, $targetH, $srcW, $srcH);
        imagedestroy($src);

        if (!$success) {
            imagedestroy($dst);
            return false;
        }

        $saved = self::gdSave($dst, $cachePath, $outputExt, $quality);
        imagedestroy($dst);

        return $saved;
    }

    /**
     * Load a GD image from disk.
     * Returns null when the format is unsupported or loading fails.
     *
     * @return GdImage|null
     */
    private static function gdLoad(string $path, string $ext): ?GdImage
    {
        $resource = match ($ext) {
            'png'         => imagecreatefrompng($path),
            'gif'         => imagecreatefromgif($path),
            'jpg', 'jpeg' => imagecreatefromjpeg($path),
            'webp'        => function_exists('imagecreatefromwebp') ? imagecreatefromwebp($path) : false,
            'avif'        => function_exists('imagecreatefromavif') ? imagecreatefromavif($path) : false,
            default       => false,
        };

        return ($resource instanceof GdImage) ? $resource : null;
    }

    /**
     * Configure the destination GD image for the correct transparency model.
     */
    private static function gdPrepareTransparency(GdImage $image, string $outputExt): void
    {
        if (in_array($outputExt, ['png', 'webp', 'avif'], true)) {
            // Full alpha channel
            imagealphablending($image, false);
            imagesavealpha($image, true);
            $transparent = imagecolorallocatealpha($image, 0, 0, 0, 127);
            if ($transparent !== false) {
                imagefill($image, 0, 0, $transparent);
            }
        } elseif ($outputExt === 'gif') {
            // Index transparency via a reserved colour
            $transparent = imagecolorallocate($image, 255, 0, 255);
            if ($transparent !== false) {
                imagecolortransparent($image, $transparent);
                imagefill($image, 0, 0, $transparent);
            }
        } else {
            // JPEG and others — fill with white to composite any alpha
            $white = imagecolorallocate($image, 255, 255, 255);
            if ($white !== false) {
                imagefill($image, 0, 0, $white);
            }
        }
    }

    /**
     * Save a GD image to disk in the specified format.
     */
    private static function gdSave(GdImage $image, string $path, string $ext, int $quality): bool
    {
        // PNG uses a compression level 0–9 (0 = no compression).
        // Map the quality value (0–100) inversely to compression level (0–9).
        $pngLevel = min(9, max(0, (int) round((100 - $quality) / 11)));

        $result = match ($ext) {
            'png'         => imagepng($image, $path, $pngLevel),
            'gif'         => imagegif($image, $path),
            'jpg', 'jpeg' => imagejpeg($image, $path, $quality),
            'webp'        => function_exists('imagewebp') ? imagewebp($image, $path, $quality) : false,
            'avif'        => function_exists('imageavif') ? imageavif($image, $path, $quality) : false,
            default       => false,
        };

        return $result !== false;
    }

    // -------------------------------------------------------------------------
    // Dimension helpers
    // -------------------------------------------------------------------------

    /**
     * Calculate the largest dimensions that fit within $maxW × $maxH while
     * preserving the aspect ratio of $srcW × $srcH.
     *
     * @return array{0: int, 1: int}
     */
    private static function fitDimensions(int $srcW, int $srcH, int $maxW, int $maxH): array
    {
        $ratio   = min($maxW / $srcW, $maxH / $srcH);
        $targetW = max(1, (int) round($srcW * $ratio));
        $targetH = max(1, (int) round($srcH * $ratio));

        return [$targetW, $targetH];
    }

    // -------------------------------------------------------------------------
    // URL helper
    // -------------------------------------------------------------------------

    /**
     * Build a URL from a base URL string and a relative filesystem path.
     * Path components are percent-encoded.
     */
    private static function buildUrl(string $baseUrl, string $relPath): string
    {
        $parts   = explode(DIRECTORY_SEPARATOR, $relPath);
        $encoded = array_map('rawurlencode', $parts);

        return $baseUrl . '/' . implode('/', $encoded);
    }
}
