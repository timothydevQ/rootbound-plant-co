<?php
/**
 * GA4 e-commerce + Rootbound-specific events pushed to dataLayer (consumed by GTM).
 *
 * Standard: view_item, add_to_cart (JS), begin_checkout, purchase (deduplicated per order).
 * Custom:   plant_finder_complete, restock_signup, giftcard_applied — they explain *why* people buy.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Conversion;

defined( 'ABSPATH' ) || exit;

final class Analytics {

	/** @var list<array<string,mixed>> */
	private array $queue = array();

	public function register(): void {
		add_action( 'wp_head', static fn() => print "<script>window.dataLayer=window.dataLayer||[];</script>\n", 1 );
		add_action( 'woocommerce_after_single_product', array( $this, 'view_item' ) );
		add_action( 'woocommerce_before_checkout_form', array( $this, 'begin_checkout' ) );
		add_action( 'woocommerce_thankyou', array( $this, 'purchase' ) );
		add_action( 'wp_footer', array( $this, 'flush' ), 99 );
	}
