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
     * Extensions that must never appear anywhere in a filename served as an
     * image. Web servers may execute files based on any extension present in
     * the name (e.g. Apache with mod_php treats image.php.jpg as PHP), so
     * the check covers every dot-separated segment, not just the last one.
     *
     * @var string[]
     */
    private static array $dangerousExtensions = [
        'php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'phar', 'phps',
        'asp', 'aspx', 'ashx', 'asmx',
        'jsp', 'jspx',
        'cfm', 'cfml',
        'cgi', 'pl',
        'sh', 'bash',
        'shtml', 'shtm',
        'htaccess', 'htpasswd',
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
     * @param string[] $excludePaths Absolute real paths to exclude.
     * @return array<int, array{name: string, display: string, path: string}>
     */
    public static function getSubcategories(string $categoryPath, array $excludePaths = []): array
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

            if ($realPath === false || in_array($realPath, $excludePaths, true)) {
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
     * Return all supported image files in $dirPath.
     *
     * By default the scan is limited to $dirPath itself (non-recursive), which
     * is the historical behavior. Pass $recursive = true to additionally scan
     * every subdirectory beneath $dirPath (using RecursiveDirectoryIterator /
     * RecursiveIteratorIterator) so images nested arbitrarily deep are
     * included as well — this is what category and subcategory pages use so
     * that all images beneath the selected path are displayed together.
     *
     * Directories whose real path appears in $excludePaths (e.g. thumbnail or
     * cache folders) are skipped entirely and never descended into. This
     * parameter is only consulted when $recursive is true, since a
     * non-recursive scan never leaves $dirPath in the first place.
     *
     * Hidden files, files with disallowed extensions, files with embedded
     * dangerous extensions, and files whose MIME type does not match an
     * allowed image type are excluded. Duplicate entries (which could arise
     * from symlinked directories during a recursive scan) are filtered out by
     * real path, and directories are guarded against symlink cycles the same
     * way.
     *
     * @param string[] $excludePaths Absolute real paths to exclude when $recursive is true.
     * @return array<int, array{path: string, url: string, name: string, file: string, ext: string, mtime: int}>
     */
    public static function getImages(
        string $dirPath,
        string $contentDir,
        string $contentUrl,
        bool   $recursive = false,
        array  $excludePaths = []
    ): array {
        if (!is_dir($dirPath)) {
            return [];
        }

        $images = [];
        $finfo  = new finfo(FILEINFO_MIME_TYPE);
        $seen   = [];

        if ($recursive) {
            $visitedDirs = [];

            $filter = new RecursiveCallbackFilterIterator(
                new RecursiveDirectoryIterator($dirPath, FilesystemIterator::SKIP_DOTS),
                static function (SplFileInfo $current) use ($excludePaths, &$visitedDirs): bool {
                    $filename = $current->getFilename();

                    if (str_starts_with($filename, '.')) {
                        return false;
                    }

                    if ($current->isDir()) {
                        $realPath = $current->getRealPath();

                        if ($realPath === false) {
                            return false;
                        }

                        if (!empty($excludePaths) && in_array($realPath, $excludePaths, true)) {
                            return false;
                        }

                        // Guard against symlink cycles: never descend into a
                        // directory whose real path has already been visited.
                        if (isset($visitedDirs[$realPath])) {
                            return false;
                        }

                        $visitedDirs[$realPath] = true;
                    }

                    return true;
                }
            );

            $iterator = new RecursiveIteratorIterator($filter, RecursiveIteratorIterator::LEAVES_ONLY);
        } else {
            $iterator = new DirectoryIterator($dirPath);
        }

        foreach ($iterator as $item) {
            if (!$item->isFile()) {
                continue;
            }

            $filename = $item->getFilename();

            if (str_starts_with($filename, '.')) {
                continue;
            }

            if (!self::isSafeFilename($filename)) {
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

            // Guard against duplicate entries, e.g. from symlinked directories
            // encountered during a recursive scan.
            if (isset($seen[$realPath])) {
                continue;
            }

            $seen[$realPath] = true;

            // Keep discovered files anchored within the configured content
            // directory even when a recursive scan follows symlinks.
            if (!PathService::isWithin($contentDir, $realPath)) {
                continue;
            }

            $mime = $finfo->file($realPath);

            if ($mime === false || !in_array($mime, self::$allowedMimeTypes, true)) {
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
     * Files with embedded dangerous extensions are excluded from the count.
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

            if (!self::isSafeFilename($filename)) {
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
     * Verify that $path is a supported image using both filename and MIME type
     * validation. Call this when validating an individual file, not during bulk
     * discovery (getImages() already validates MIME types inline).
     */
    public static function isValidImage(string $path): bool
    {
        if (!is_file($path) || !is_readable($path)) {
            return false;
        }

        $filename = basename($path);

        if (!self::isSafeFilename($filename)) {
            return false;
        }

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if (!in_array($ext, self::$allowedExtensions, true)) {
            return false;
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($path);

        if ($mime === false) {
            return false;
        }

        return in_array($mime, self::$allowedMimeTypes, true);
    }

    /**
     * Return true when the filename is safe to serve as an image.
     *
     * A filename is considered unsafe when any dot-separated segment after the
     * base name matches a known server-side executable or configuration
     * extension. This guards against filenames such as shell.php.jpg or
     * image.phtml.png that bypass naive extension checks and may be executed
     * by web servers that act on any extension in the filename.
     *
     * The check is case-insensitive. A filename with no dot (and therefore no
     * file extension) is always rejected.
     */
    public static function isSafeFilename(string $filename): bool
    {
        if ($filename === '' || str_starts_with($filename, '.')) {
            return false;
        }

        $parts = explode('.', strtolower($filename));

        // A filename with no dot has no extension and cannot be a named image.
        if (count($parts) < 2) {
            return false;
        }

        // Every dot-separated segment after the base name is a potential
        // extension. Reject when any segment matches a dangerous type.
        $segments = array_slice($parts, 1);

        foreach ($segments as $segment) {
            if (in_array($segment, self::$dangerousExtensions, true)) {
                return false;
            }
        }

        return true;
    }
}
