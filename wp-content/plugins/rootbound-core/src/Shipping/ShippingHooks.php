<?php
/**
 * Checkout-time shipping rules: state restrictions, climate notes and winter-hold consent.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Shipping;

use Rootbound\Core\Catalog\CareAdmin;
use Rootbound\Core\Support\Settings;

defined( 'ABSPATH' ) || exit;

final class ShippingHooks {

	public function __construct( private Settings $settings ) {}

	public function register(): void {
		add_action( 'woocommerce_after_checkout_validation', array( $this, 'validate' ), 10, 2 );
		add_action( 'woocommerce_check_cart_items', array( $this, 'cart_notice' ) );
		add_action( 'woocommerce_review_order_before_payment', array( $this, 'climate_notice' ), 5 );
		add_action( 'woocommerce_checkout_create_order', array( $this, 'stamp_order' ), 10, 2 );
		add_action( 'woocommerce_admin_order_data_after_shipping_address', array( $this, 'admin_panel' ) );
	}

	/** @return list<array{name:string,restricted:list<string>}> */
	private function cart_items(): array {
		$items = array();
		foreach ( WC()->cart ? WC()->cart->get_cart() : array() as $line ) {
			$p = $line['data'];
			if ( $p instanceof \WC_Product ) {
				$items[] = array( 'name' => $p->get_name(), 'restricted' => CareAdmin::restricted_states( $p ) );
			}
		}
		return $items;
	}
