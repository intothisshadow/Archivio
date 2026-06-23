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
 * Category and image discovery, sorting, pagination, and image counting.
 */
class GalleryService
{
    /** @var string[] */
    private static array $allowedExtensions = ['png', 'gif', 'jpg', 'jpeg', 'webp', 'avif'];

    /** @var string[] */
    private static array $allowedMimeTypes = [
        'image/png',
        'image/gif',
        'image/jpeg',
        'image/webp',
        'image/avif',
    ];

    /**
     * Return all first-level directories in the content directory as categories,
     * sorted by name. Hidden directories are excluded.
     *
     * Pass real paths to $excludePaths to omit directories such as thumbnail
     * or cache folders that live inside the content directory.
     *
     * @param string[] $excludePaths Absolute real paths to exclude.
     * @return array<int, array{name: string, display: string, path: string}>
     */
    public static function getCategories(string $contentDir, array $excludePaths = []): array
    {
        if (!is_dir($contentDir)) {
            return [];
        }

        $categories = [];
        $iterator   = new DirectoryIterator($contentDir);

        foreach ($iterator as $item) {
            if ($item->isDot() || !$item->isDir()) {
                continue;
            }

            $name = $item->getFilename();

            if (str_starts_with($name, '.')) {
                continue;
            }

            $realPath = $item->getRealPath();

            if ($realPath === false) {
                continue;
            }

            if (!empty($excludePaths) && in_array($realPath, $excludePaths, true)) {
                continue;
            }

            $categories[] = [
                'name'    => $name,
                'display' => PathService::displayName($name),
                'path'    => $realPath,
            ];
        }

        usort($categories, static fn(array $a, array $b): int => strnatcasecmp($a['name'], $b['name']));

        return $categories;
    }

    /**
     * Return all second-level directories within a category directory as
     * subcategories, sorted by name. Hidden directories are excluded.
     *
     * @return array<int, array{name: string, display: string, path: string}>
     */
    public static function getSubcategories(string $categoryPath): array
    {
        if (!is_dir($categoryPath)) {
            return [];
        }

        $subcategories = [];
        $iterator      = new DirectoryIterator($categoryPath);

        foreach ($iterator as $item) {
            if ($item->isDot() || !$item->isDir()) {
                continue;
            }

            $name = $item->getFilename();

            if (str_starts_with($name, '.')) {
                continue;
            }

            $realPath = $item->getRealPath();

            if ($realPath === false) {
                continue;
            }

            $subcategories[] = [
                'name'    => $name,
                'display' => PathService::displayName($name),
                'path'    => $realPath,
            ];
        }

        usort($subcategories, static fn(array $a, array $b): int => strnatcasecmp($a['name'], $b['name']));

        return $subcategories;
    }

    /**
     * Return all supported image files in $dirPath (non-recursive).
     * Hidden files and files with disallowed extensions are excluded.
     *
     * @return array<int, array{path: string, url: string, name: string, file: string, ext: string, mtime: int}>
     */
    public static function getImages(string $dirPath, string $contentDir, string $contentUrl): array
    {
        if (!is_dir($dirPath)) {
            return [];
        }

        $images   = [];
        $iterator = new DirectoryIterator($dirPath);

        foreach ($iterator as $item) {
            if (!$item->isFile()) {
                continue;
            }

            $filename = $item->getFilename();

            if (str_starts_with($filename, '.')) {
                continue;
            }

            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

            if (!in_array($ext, self::$allowedExtensions, true)) {
                continue;
            }

            $realPath = $item->getRealPath();

            if ($realPath === false) {
                continue;
            }

            $images[] = [
                'path'  => $realPath,
                'url'   => PathService::imageUrl($realPath, $contentDir, $contentUrl),
                'name'  => pathinfo($filename, PATHINFO_FILENAME),
                'file'  => $filename,
                'ext'   => $ext,
                'mtime' => $item->getMTime(),
            ];
        }

        return $images;
    }

    /**
     * Count supported image files in $dirPath.
     * When $recursive is true, images in subdirectories are included.
     */
    public static function countImages(string $dirPath, bool $recursive = false): int
    {
        if (!is_dir($dirPath)) {
            return 0;
        }

        if ($recursive) {
            $inner    = new RecursiveDirectoryIterator($dirPath, FilesystemIterator::SKIP_DOTS);
            $iterator = new RecursiveIteratorIterator($inner);
        } else {
            $iterator = new DirectoryIterator($dirPath);
        }

        $count = 0;

        foreach ($iterator as $item) {
            if (!$item->isFile()) {
                continue;
            }

            $filename = $item->getFilename();

            if (str_starts_with($filename, '.')) {
                continue;
            }

            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

            if (in_array($ext, self::$allowedExtensions, true)) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Sort an image array by the given field ('name' or 'date') and direction.
     *
     * @param array<int, array{path: string, url: string, name: string, file: string, ext: string, mtime: int}> $images
     * @return array<int, array{path: string, url: string, name: string, file: string, ext: string, mtime: int}>
     */
    public static function sortImages(array $images, string $field, string $order): array
    {
        usort($images, static function (array $a, array $b) use ($field): int {
            return match ($field) {
                'date'  => $a['mtime'] <=> $b['mtime'],
                default => strnatcasecmp($a['name'], $b['name']),
            };
        });

        if ($order === 'desc') {
            $images = array_reverse($images);
        }

        return $images;
    }

    /**
     * Slice $items to the requested $page and return the slice along with
     * pagination metadata.
     *
     * @param array<int, mixed> $items
     * @return array{items: array<int, mixed>, total: int, pages: int, page: int}
     */
    public static function paginate(array $items, int $page, int $perPage): array
    {
        $total = count($items);
        $pages = $perPage > 0 ? (int) ceil($total / $perPage) : 1;
        $pages = max(1, $pages);
        $page  = max(1, min($page, $pages));

        return [
            'items' => array_slice($items, ($page - 1) * $perPage, $perPage),
            'total' => $total,
            'pages' => $pages,
            'page'  => $page,
        ];
    }

    /**
     * Verify that $path is a supported image using MIME type detection.
     * Call this only when validating an individual file, not during bulk discovery.
     */
    public static function isValidImage(string $path): bool
    {
        if (!is_file($path) || !is_readable($path)) {
            return false;
        }

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if (!in_array($ext, self::$allowedExtensions, true)) {
            return false;
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($path);

        return in_array($mime, self::$allowedMimeTypes, true);
    }
}
