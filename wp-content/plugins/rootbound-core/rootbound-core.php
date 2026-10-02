<?php
/**
 * Plugin Name:       Rootbound Core
 * Description:       Live-plant shipping (ship windows, climate protection, distance zones, state restrictions), gift cards, Plant Finder, bundles, back-in-stock alerts, care reminders, security, performance and Cloudflare integration for Rootbound Plant Co.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      8.1
 * Requires Plugins:  woocommerce
 * Author:            Timothy J. Cote II
 * Text Domain:       rootbound-core
 *
 * @package Rootbound\Core
 */

defined( 'ABSPATH' ) || exit;

define( 'ROOTBOUND_VERSION', '1.0.0' );
define( 'ROOTBOUND_DB_VERSION', '3' );
define( 'ROOTBOUND_FILE', __FILE__ );
define( 'ROOTBOUND_DIR', plugin_dir_path( __FILE__ ) );
define( 'ROOTBOUND_URL', plugin_dir_url( __FILE__ ) );

spl_autoload_register(
	static function ( string $class_name ): void {
		$prefix = 'Rootbound\\Core\\';
		if ( str_starts_with( $class_name, $prefix ) ) {
			$file = ROOTBOUND_DIR . 'src/' . str_replace( '\\', '/', substr( $class_name, strlen( $prefix ) ) ) . '.php';
			if ( is_readable( $file ) ) {
				require $file;
			}
		}
	}
);

add_action(
	'before_woocommerce_init',
	static function (): void {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, false );
		}
	}
);

register_activation_hook( __FILE__, array( \Rootbound\Core\Support\Installer::class, 'install' ) );
add_action( 'plugins_loaded', array( \Rootbound\Core\Plugin::class, 'boot' ), 20 );
