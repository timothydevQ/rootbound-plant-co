<?php
/**
 * Checkout field rules for a live-plant shop.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Checkout;

use Rootbound\Core\Catalog\CareAdmin;

defined( 'ABSPATH' ) || exit;

final class CheckoutRules {

	public function register(): void {
		add_filter( 'woocommerce_checkout_fields', array( $this, 'fields' ), 20 );
		add_action( 'woocommerce_after_checkout_validation', array( $this, 'validate' ), 20, 2 );
		add_filter( 'woocommerce_order_button_text', static fn() => __( 'Place order — we\'ll pack it with care', 'rootbound-core' ) );
	}

	/**
	 * Email first, company out, phone required (carriers call before leaving a plant outside in bad weather).
	 *
	 * @param array<string,array<string,array<string,mixed>>> $fields
	 */
	public function fields( array $fields ): array {
		unset( $fields['billing']['billing_company'], $fields['shipping']['shipping_company'] );
