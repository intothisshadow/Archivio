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

// On-demand thumbnail endpoint. The output is an image, so errors are only
// logged and any stray output from included files is discarded.
ini_set('display_errors', '0');
ob_start();

try {
    require __DIR__ . '/includes/ConfigService.php';
    require __DIR__ . '/includes/PathService.php';
    require __DIR__ . '/includes/GalleryService.php';
    require __DIR__ . '/includes/ThumbnailService.php';
    require __DIR__ . '/includes/OnDemandThumbnailService.php';

    $response = OnDemandThumbnailService::handle($_GET, $_SERVER, ConfigService::load(__DIR__));
} catch (\Throwable $e) {
    error_log('Archivio thumbnail: ' . $e->getMessage());
    $response = ['status' => 500, 'headers' => ['Cache-Control' => 'no-store'], 'body' => ''];
}

ob_end_clean();
http_response_code($response['status']);

foreach ($response['headers'] as $name => $value) {
    header($name . ': ' . $value);
}

echo $response['body'];
