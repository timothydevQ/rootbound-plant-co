<?php
/**
 * Redeeming gift cards at checkout.
 *
 *  1. Customer enters a code → wc-ajax=rb_apply_giftcard (nonce + per-IP rate limit to stop guessing).
 *  2. Applied card IDs live in the WooCommerce session; each appears as a negative, non-taxable fee
 *     capped at what's left to pay — so one card can cover part of an order and a payment method the rest.
 *  3. When the order is placed, balances are debited atomically. If a card was spent elsewhere in the
 *     meantime, checkout stops with a clear message instead of giving away free plants.
 *  4. Cancelled/failed/fully refunded orders put the money back on the card (idempotent).
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Giftcards;

use Rootbound\Core\Security\Hardening;
use Rootbound\Core\Security\RateLimiter;
use Rootbound\Core\Security\TransientStore;

defined( 'ABSPATH' ) || exit;

final class Redemption {

	private const SESSION = 'rb_giftcards';

	public function __construct( private Ledger $ledger ) {}

	public function register(): void {
		add_action( 'woocommerce_review_order_before_payment', array( $this, 'field' ), 8 );
		add_action( 'wc_ajax_rb_apply_giftcard', array( $this, 'ajax_apply' ) );
		add_action( 'wc_ajax_rb_remove_giftcard', array( $this, 'ajax_remove' ) );
		add_action( 'woocommerce_cart_calculate_fees', array( $this, 'apply_fees' ), 99 );
		add_action( 'woocommerce_checkout_create_order_fee_item', array( $this, 'tag_fee' ), 10, 4 );
		add_action( 'woocommerce_checkout_order_processed', array( $this, 'debit' ), 5, 3 );
		foreach ( array( 'cancelled', 'failed', 'refunded' ) as $status ) {
			add_action( "woocommerce_order_status_{$status}", array( $this, 'reverse' ) );
		}
		add_action( 'wp_enqueue_scripts', array( $this, 'assets' ) );
	}

	/** @return array<int,string> card_id => last4 */
	private function applied(): array {
		return WC()->session ? (array) WC()->session->get( self::SESSION, array() ) : array();
	}

	public function assets(): void {
		if ( ! is_checkout() || is_order_received_page() ) {
			return;
		}
		wp_enqueue_script( 'rootbound-checkout', ROOTBOUND_URL . 'assets/js/checkout.js', array( 'jquery', 'wc-checkout' ), ROOTBOUND_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
		wp_localize_script(
			'rootbound-checkout',
			'RootboundCheckout',
			array(
				'apply'  => \WC_AJAX::get_endpoint( 'rb_apply_giftcard' ),
				'remove' => \WC_AJAX::get_endpoint( 'rb_remove_giftcard' ),
				'nonce'  => wp_create_nonce( 'rb_giftcard' ),
			)
		);
		wp_enqueue_style( 'rootbound', ROOTBOUND_URL . 'assets/css/rootbound.css', array(), ROOTBOUND_VERSION );
	}
