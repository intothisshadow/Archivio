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
 * Single source of truth for the application version.
 *
 * Archivio has no admin panel or public-facing version display, so this
 * file exists purely so that anything which ever needs the running
 * version — a future debug/admin page, an update checker, bug-report
 * output, log lines, etc. — can read one canonical value instead of each
 * caller hardcoding or duplicating the string.
 *
 * On every version bump, update this value together with:
 *   - README.md          ("**Version:**" line)
 *   - config.php          (`@version` tag in the header docblock)
 *   - index.php           (`@version` tag in the header docblock)
 *   - docs/CHANGELOG.md   (new version heading)
 */

return '1.1.0';
