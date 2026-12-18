<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Mastodon\AuditLog;

/**
 * Admin audit log operations of the app.
 */
enum Operation: string {
	case AccountConnected = 'integration_mastodon.account.connected';
	case AccountDisconnected = 'integration_mastodon.account.disconnected';
	case AdminConfigUpdated = 'integration_mastodon.admin_config.updated';
}
