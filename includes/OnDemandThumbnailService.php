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
 * Builds the HTTP response for a thumbnail generated on request.
 * Nothing is written to disk.
 *
 * Size, quality, and format come only from the configuration, so a visitor
 * cannot force repeated resizes of one image at many sizes.
 */
class OnDemandThumbnailService
{
    /** @var array<string, string> */
    private static array $contentTypes = [
        'png'  => 'image/png',
        'gif'  => 'image/gif',
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
        'avif' => 'image/avif',
    ];

    /**
     * @param array<array-key, mixed> $query  Request query parameters.
     * @param array<array-key, mixed> $server Server variables.
     * @param array<string, mixed>    $config
     * @return array{status: int, headers: array<string, string>, body: string}
     */
    public static function handle(array $query, array $server, array $config): array
    {
        if (!(bool) ($config['enable_on_demand_thumbnails'] ?? false)) {
            return self::notFound();
        }

        $contentDir = realpath((string) ($config['content_dir'] ?? ''));

        if ($contentDir === false) {
            error_log('Archivio thumbnail: content directory not found.');

            return self::notFound();
        }

        $path = self::resolveSource($query['src'] ?? null, $contentDir, $config);

        if ($path === null) {
            return self::notFound();
        }

        $mtime = filemtime($path);
        $size  = filesize($path);

        if ($mtime === false || $size === false) {
            return self::notFound();
        }

        $settings = ThumbnailService::settings($config);
        $etag     = '"' . substr(hash('sha256', implode('|', [
            $path,
            $mtime,
            $size,
            ...array_values($settings),
            ThumbnailService::detectLibrary(),
        ])), 0, 32) . '"';

        $days    = max(0, (int) ($config['thumbnail_browser_cache_days'] ?? 30));
        $headers = [
            'Cache-Control' => 'public, max-age=' . ($days * 86400) . ($days > 0 ? ', immutable' : ''),
            'ETag'          => $etag,
            'Last-Modified' => gmdate('D, d M Y H:i:s', $mtime) . ' GMT',
        ];

        // Checked before any image work, so revalidation stays cheap.
        if (self::isNotModified($server, $etag, $mtime)) {
            return ['status' => 304, 'headers' => $headers, 'body' => ''];
        }

        $sourceExt = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $outputExt = ThumbnailService::outputExtension($settings['format'], $sourceExt);
        $data      = self::fitsAsIs($path, $sourceExt, $outputExt, $settings)
            ? file_get_contents($path)
            : ThumbnailService::render($path, $sourceExt, $config);

        if ($data === null || $data === false) {
            error_log('Archivio thumbnail: could not create a thumbnail for ' . $path);

            return [
                'status'  => 302,
                'headers' => [
                    'Location'      => PathService::imageUrl($path, $contentDir, (string) $config['content_url']),
                    'Cache-Control' => 'no-store',
                ],
                'body'    => '',
            ];
        }

        return [
            'status'  => 200,
            'headers' => $headers + [
                'Content-Type'           => self::$contentTypes[$outputExt] ?? 'application/octet-stream',
                'Content-Length'         => (string) strlen($data),
                'X-Content-Type-Options' => 'nosniff',
            ],
            'body'    => $data,
        ];
    }

    /**
     * Turn the src parameter into the real path of a servable image, or null.
     *
     * @param array<string, mixed> $config
     */
    private static function resolveSource(mixed $src, string $contentDir, array $config): ?string
    {
        if (!is_string($src) || $src === '') {
            return null;
        }

        $segments = explode('/', $src);

        foreach ($segments as $segment) {
            if (!PathService::isValidSegment($segment)) {
                return null;
            }
        }

        $path = PathService::resolveWithin($contentDir, ...$segments);

        if (
            $path === false
            || PathService::isExcluded($path, ThumbnailService::excludedRealPaths($config))
            || !GalleryService::isValidImage($path)
        ) {
            return null;
        }

        return $path;
    }

    /**
     * @param array<array-key, mixed> $server
     */
    private static function isNotModified(array $server, string $etag, int $mtime): bool
    {
        $ifNoneMatch = (string) ($server['HTTP_IF_NONE_MATCH'] ?? '');

        // If-None-Match takes precedence over If-Modified-Since (RFC 9110).
        if ($ifNoneMatch !== '') {
            foreach (explode(',', $ifNoneMatch) as $candidate) {
                $candidate = trim($candidate);

                if (str_starts_with($candidate, 'W/')) {
                    $candidate = substr($candidate, 2);
                }

                if ($candidate === $etag) {
                    return true;
                }
            }

            return false;
        }

        $since = strtotime((string) ($server['HTTP_IF_MODIFIED_SINCE'] ?? ''));

        return $since !== false && $since >= $mtime;
    }

    /**
     * True when the original already fits and needs no format change.
     *
     * @param array{width: int, height: int, quality: int, format: string} $settings
     */
    private static function fitsAsIs(string $path, string $sourceExt, string $outputExt, array $settings): bool
    {
        if ($outputExt !== ($sourceExt === 'jpeg' ? 'jpg' : $sourceExt)) {
            return false;
        }

        $dimensions = getimagesize($path);

        return $dimensions !== false
            && $dimensions[0] > 0
            && $dimensions[1] > 0
            && $dimensions[0] <= $settings['width']
            && $dimensions[1] <= $settings['height'];
    }

    /**
     * @return array{status: int, headers: array<string, string>, body: string}
     */
    private static function notFound(): array
    {
        return ['status' => 404, 'headers' => ['Cache-Control' => 'no-store'], 'body' => ''];
    }
}
