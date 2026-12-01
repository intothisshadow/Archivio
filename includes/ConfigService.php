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
 * Configuration loading.
 */
class ConfigService
{
    /**
     * Load config.php from $dir and apply the optional config.local.php on top.
     * A broken local file is logged and ignored, so its error output cannot
     * expose server paths to visitors.
     *
     * @return array<string, mixed>
     */
    public static function load(string $dir): array
    {
        /** @var array<string, mixed> $config */
        $config    = require $dir . '/config.php';
        $localPath = $dir . '/config.local.php';

        if (!is_file($localPath)) {
            return $config;
        }

        try {
            $local = require $localPath;
        } catch (\Throwable $e) {
            error_log('Archivio: config.local.php ignored: ' . $e->getMessage() . ' on line ' . $e->getLine());

            return $config;
        }

        if (!is_array($local)) {
            error_log('Archivio: config.local.php ignored: it does not return an array.');

            return $config;
        }

        return array_replace($config, $local);
    }
}
