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
