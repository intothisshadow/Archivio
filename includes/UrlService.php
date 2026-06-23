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
     * Strip any characters that are not alphanumeric, spaces, underscores, or hyphens.
     * This prevents injection while preserving valid directory names.
     */
    public static function sanitize(string $value): string
    {
        $cleaned = preg_replace('/[^a-zA-Z0-9 _\-]/', '', $value);

        return $cleaned ?? '';
    }

    /**
     * Build a URL that links to a category page.
     */
    public static function categoryUrl(
        string $category,
        int    $page  = 1,
        string $sort  = '',
        string $order = ''
    ): string {
        return self::buildUrl(['category' => $category], $page, $sort, $order);
    }

    /**
     * Build a URL that links to a subcategory page.
     */
    public static function subcategoryUrl(
        string $category,
        string $subcategory,
        int    $page  = 1,
        string $sort  = '',
        string $order = ''
    ): string {
        return self::buildUrl(
            ['category' => $category, 'subcategory' => $subcategory],
            $page,
            $sort,
            $order
        );
    }

    /**
     * Build a URL for a specific page within the current category / subcategory context.
     * Used by pagination and sort controls.
     */
    public static function pageUrl(
        string $category,
        string $subcategory,
        int    $page,
        string $sort,
        string $order
    ): string {
        $params = [];

        if ($category !== '') {
            $params['category'] = $category;
        }

        if ($subcategory !== '') {
            $params['subcategory'] = $subcategory;
        }

        return self::buildUrl($params, $page, $sort, $order);
    }

    /**
     * Assemble a query string from the given base params plus optional page,
     * sort, and order values.
     *
     * @param array<string, string> $params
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
