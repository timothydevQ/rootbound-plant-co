<?php
/**
 * "This is a gift" at checkout: gift note (printed on a card in the box) and a gift receipt
 * (no prices on the packing slip). Plants are a top gifting category — this is table stakes.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Checkout;

defined( 'ABSPATH' ) || exit;

final class GiftOptions {

	private const MAX = 200;

	public function register(): void {
		add_action( 'woocommerce_after_order_notes', array( $this, 'fields' ) );
		add_action( 'woocommerce_after_checkout_validation', array( $this, 'validate' ), 30, 2 );
		add_action( 'woocommerce_checkout_create_order', array( $this, 'save' ) );
		add_action( 'woocommerce_admin_order_data_after_billing_address', array( $this, 'admin' ) );
		add_action( 'woocommerce_email_after_order_table', array( $this, 'email' ), 10, 3 );
	}
