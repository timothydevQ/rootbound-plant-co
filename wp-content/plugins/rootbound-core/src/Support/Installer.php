<?php
/**
 * Custom tables (dbDelta) with versioned upgrades.
 *
 *   {prefix}rb_giftcards      one row per card — code stored as an HMAC, never plaintext
 *   {prefix}rb_giftcard_tx    append-only ledger of debits/credits (audit trail)
 *   {prefix}rb_restock        back-in-stock subscriptions
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Support;

defined( 'ABSPATH' ) || exit;

final class Installer {

	public static function install(): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c = $wpdb->get_charset_collate();

		dbDelta(
			"CREATE TABLE {$wpdb->prefix}rb_giftcards (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				code_hash CHAR(64) NOT NULL,
				last4 CHAR(4) NOT NULL,
				initial_amount DECIMAL(12,2) NOT NULL,
				balance DECIMAL(12,2) NOT NULL,
				currency CHAR(3) NOT NULL DEFAULT 'USD',
				order_id BIGINT UNSIGNED NULL,
				recipient_email VARCHAR(190) NULL,
				status VARCHAR(20) NOT NULL DEFAULT 'active',
				created_at DATETIME NOT NULL,
				expires_at DATETIME NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY code_hash (code_hash),
				KEY order_id (order_id)
			) $c;
			CREATE TABLE {$wpdb->prefix}rb_giftcard_tx (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				card_id BIGINT UNSIGNED NOT NULL,
				order_id BIGINT UNSIGNED NULL,
				amount DECIMAL(12,2) NOT NULL,
				type VARCHAR(20) NOT NULL,
				note VARCHAR(255) NULL,
				created_at DATETIME NOT NULL,
				PRIMARY KEY  (id),
				KEY card_id (card_id),
				KEY order_type (order_id, type)
			) $c;
			CREATE TABLE {$wpdb->prefix}rb_restock (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				product_id BIGINT UNSIGNED NOT NULL,
				email VARCHAR(190) NOT NULL,
				token CHAR(32) NOT NULL,
				created_at DATETIME NOT NULL,
				notified_at DATETIME NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY product_email (product_id, email),
				KEY pending (product_id, notified_at)
			) $c;"
		);
		update_option( 'rootbound_db_version', ROOTBOUND_DB_VERSION );
		add_option( Settings::OPTION, Settings::defaults() );
	}

	public static function maybe_upgrade(): void {
		if ( get_option( 'rootbound_db_version' ) !== ROOTBOUND_DB_VERSION ) {
			self::install();
		}
	}
}
