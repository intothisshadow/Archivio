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
 * URL generation and query parameter handling.
 */
class UrlService
{
    /**
     * Read a string parameter from $_GET, sanitize it, and return it.
     * Returns $default when the parameter is absent or invalid.
     */
    public static function getParam(string $name, string $default = ''): string
    {
        if (!isset($_GET[$name]) || !is_string($_GET[$name])) {
            return $default;
        }

        return self::sanitize($_GET[$name]);
    }

    /**
     * Read an integer parameter from $_GET.
     * Returns $default when the parameter is absent, empty, or non-integer.
     */
    public static function getIntParam(string $name, int $default = 1): int
    {
        if (!isset($_GET[$name])) {
            return $default;
        }

        $value = filter_var($_GET[$name], FILTER_VALIDATE_INT);

        return ($value === false) ? $default : (int) $value;
    }

    /**
     * Read the current folder path from $_GET['path']. Each element represents one directory name, from
     * the content root down to the currently viewed folder — e.g.
     * ?path[]=Star_Trek_Voyager&path[]=Season4 becomes ['Star_Trek_Voyager', 'Season4'].
     *
     * Falls back to the legacy 'category' / 'subcategory' query parameters
     * when 'path' is absent, so links generated before folder-mirrored
     * navigation was introduced keep working.
     *
     * Segments are returned unmodified so that any directory name can be
     * addressed. Resolve them with PathService::resolveWithin() before use,
     * and escape them before output.
     *
     * @return string[]
     */
    public static function getPathParam(): array
    {
        if (isset($_GET['path']) && is_array($_GET['path'])) {
            $segments = [];

            foreach ($_GET['path'] as $segment) {
                if (!is_string($segment) || $segment === '') {
                    continue;
                }

                $segments[] = $segment;
            }

            return $segments;
        }

        // Legacy fallback: ?category=X&subcategory=Y
        $legacy   = [];
        $category = self::getRawParam('category');

        if ($category !== '') {
            $legacy[] = $category;

            $subcategory = self::getRawParam('subcategory');

            if ($subcategory !== '') {
                $legacy[] = $subcategory;
            }
        }

        return $legacy;
    }

    private static function getRawParam(string $name): string
    {
        return isset($_GET[$name]) && is_string($_GET[$name]) ? $_GET[$name] : '';
    }

    /**
     * Strip any characters that are not alphanumeric, spaces, underscores, or hyphens.
     * This prevents injection while preserving valid directory names.
     */
    public static function sanitize(string $value): string
    {
        $cleaned = preg_replace('/[^a-zA-Z0-9 _\-]/', '', $value);

        return $cleaned ?? '';
    }

    /**
     * Build a URL that links to the folder identified by $path (an ordered
     * list of directory names from the content root down to the target
     * folder). Pass an empty array to link back to the home page.
     *
     * @param string[] $path
     */
    public static function pathUrl(
        array  $path,
        int    $page  = 1,
        string $sort  = '',
        string $order = ''
    ): string {
        $params = $path !== [] ? ['path' => $path] : [];

        return self::buildUrl($params, $page, $sort, $order);
    }

    /**
     * Assemble a query string from the given base params plus optional page,
     * sort, and order values.
     *
     * @param array<string, string|string[]> $params
     */
    private static function buildUrl(array $params, int $page, string $sort, string $order): string
    {
        if ($page > 1) {
            $params['page'] = (string) $page;
        }

        if ($sort !== '') {
            $params['sort'] = $sort;
        }

        // Only include order in the URL when it differs from the default.
        if ($order === 'desc') {
            $params['order'] = $order;
        }

        if (empty($params)) {
            return '?';
        }

        return '?' . http_build_query($params);
    }
}
