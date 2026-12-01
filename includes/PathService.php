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
 * Filesystem path validation and path-to-URL helpers.
 */
class PathService
{
    /**
     * Return true when $segment can name a single visible file or directory.
     * Rejects empty, hidden (including "." and ".."), and multi-part names.
     */
    public static function isValidSegment(string $segment): bool
    {
        return $segment !== ''
            && !str_starts_with($segment, '.')
            && strpbrk($segment, "/\\\0") === false;
    }

    /**
     * Resolve a path formed by joining $base with $parts and confirm it stays
     * within $base. Returns the real path on success, false on failure.
     */
    public static function resolveWithin(string $base, string ...$parts): string|false
    {
        $realBase = realpath($base);
        if ($realBase === false) {
            return false;
        }

        $joined = $realBase;
        foreach ($parts as $part) {
            if ($part === '') {
                continue;
            }
            if (!self::isValidSegment($part)) {
                return false;
            }
            $joined .= DIRECTORY_SEPARATOR . $part;
        }

        $realJoined = realpath($joined);
        if ($realJoined === false) {
            return false;
        }

        if (!self::isWithin($realBase, $realJoined)) {
            return false;
        }

        return $realJoined;
    }

    /**
     * Return true when $path is equal to or is contained within $base.
     * Both arguments must already be resolved real paths.
     */
    public static function isWithin(string $base, string $path): bool
    {
        $base = rtrim($base, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

        return str_starts_with($path . DIRECTORY_SEPARATOR, $base);
    }

    /**
     * Return true when $path is one of the excluded directories or inside one.
     * All arguments must already be resolved real paths.
     *
     * @param string[] $excludePaths
     */
    public static function isExcluded(string $path, array $excludePaths): bool
    {
        foreach ($excludePaths as $excluded) {
            if (self::isWithin($excluded, $path)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Build a relative URL for an image given its real filesystem path.
     * Path components are percent-encoded so the URL is safe for use in HTML.
     */
    public static function imageUrl(string $imagePath, string $contentDir, string $contentUrl): string
    {
        $relPath = ltrim(substr($imagePath, strlen($contentDir)), DIRECTORY_SEPARATOR);
        $parts   = explode(DIRECTORY_SEPARATOR, $relPath);
        $encoded = array_map('rawurlencode', $parts);

        return rtrim($contentUrl, '/') . '/' . implode('/', $encoded);
    }

    /**
     * Derive human-readable alt text from an image filename.
     * Removes the extension and converts underscores and hyphens to spaces.
     */
    public static function altText(string $filename): string
    {
        $name = pathinfo($filename, PATHINFO_FILENAME);

        return str_replace(['_', '-'], ' ', $name);
    }

    /**
     * Convert a directory name into a human-readable display name.
     * Underscores and hyphens are replaced with spaces.
     */
    public static function displayName(string $dirName): string
    {
        return str_replace(['_', '-'], ' ', $dirName);
    }
}
