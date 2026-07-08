<?php
/**
 * Composition root.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core;

use Rootbound\Core\Admin\Dashboard;
use Rootbound\Core\Catalog\CareAdmin;
use Rootbound\Core\Catalog\PlantFinderController;
use Rootbound\Core\Checkout\CheckoutRules;
use Rootbound\Core\Checkout\GiftOptions;
use Rootbound\Core\Cli\Commands;
use Rootbound\Core\Conversion\Analytics;
use Rootbound\Core\Conversion\BackInStock;
use Rootbound\Core\Conversion\BundleHooks;
use Rootbound\Core\Conversion\CareReminders;
use Rootbound\Core\Giftcards\Issuer;
use Rootbound\Core\Giftcards\Ledger;
use Rootbound\Core\Giftcards\Redemption;
use Rootbound\Core\Integrations\CloudflarePurge;
use Rootbound\Core\Performance\Optimizer;
use Rootbound\Core\Security\Hardening;
use Rootbound\Core\Shipping\LivePlantsMethod;
use Rootbound\Core\Shipping\ShippingHooks;
use Rootbound\Core\Shipping\ShipWindowController;
use Rootbound\Core\Support\Installer;
use Rootbound\Core\Support\Settings;

defined( 'ABSPATH' ) || exit;

final class Plugin {

	public static function boot(): void {
		static $booted = false;
		if ( $booted ) {
			return;
		}
		$booted   = true;
		$settings = new Settings();

		Installer::maybe_upgrade();
		( new Hardening() )->register();
		( new Optimizer() )->register();

		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action(
				'admin_notices',
				static fn() => print '<div class="notice notice-error"><p>' . esc_html__( 'Rootbound Core needs WooCommerce. Store features are paused.', 'rootbound-core' ) . '</p></div>'
			);
			return;
		}

		$ledger = new Ledger();

		add_action(
			'wp_enqueue_scripts',
			static function (): void {
				if ( is_woocommerce() || is_cart() || is_checkout() ) {
					wp_enqueue_style( 'rootbound', ROOTBOUND_URL . 'assets/css/rootbound.css', array(), ROOTBOUND_VERSION );
				}
			}
		);

		// Catalog + discovery.
		( new CareAdmin() )->register();
		( new PlantFinderController() )->register();

		// Shipping.
		add_filter(
			'woocommerce_shipping_methods',
			static function ( array $methods ): array {
				$methods['rootbound_live_plants'] = LivePlantsMethod::class;
				return $methods;
			}
		);
		( new ShippingHooks( $settings ) )->register();
		( new ShipWindowController( $settings ) )->register();

		// Checkout + payments.
		( new CheckoutRules() )->register();
		( new GiftOptions() )->register();
		( new Redemption( $ledger ) )->register();
		( new Issuer( $ledger, $settings ) )->register();

		// Conversion + retention.
		( new BundleHooks( $settings ) )->register();
		( new BackInStock() )->register();
		( new CareReminders( $settings ) )->register();
		( new Analytics() )->register();

		// Ops.
		( new CloudflarePurge() )->register();
		( new Dashboard( $ledger ) )->register();
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'rootbound', new Commands( $settings, $ledger ) );
		}
	}
}
