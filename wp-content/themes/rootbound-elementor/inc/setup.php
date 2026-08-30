<?php
/**
 * Theme supports + the site-wide ship-window bar.
 *
 * @package RootboundElementor
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	static function (): void {
		add_theme_support(
			'woocommerce',
