<?php
/**
 * Applies the Mix & Match bundle discount and nudges shoppers toward the next tier.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Conversion;

use Rootbound\Core\Support\Settings;

defined( 'ABSPATH' ) || exit;

final class BundleHooks {

	public function __construct( private Settings $settings ) {}

	public function register(): void {
		add_action( 'woocommerce_cart_calculate_fees', array( $this, 'apply' ), 10 );
		add_action( 'woocommerce_before_cart_table', array( $this, 'nudge' ) );
		add_action( 'woocommerce_before_mini_cart_contents', array( $this, 'nudge' ) );
		add_filter( 'woocommerce_add_to_cart_fragments', array( $this, 'fragment' ) );
	}

	private function engine(): BundleDiscount {
		return new BundleDiscount( (array) $this->settings->get( 'bundle_tiers' ) );
	}

	/** @return list<array{price:float,qty:int}> */
	private function eligible( \WC_Cart $cart ): array {
		$slug  = (string) $this->settings->get( 'bundle_category' );
		$lines = array();
		foreach ( $cart->get_cart() as $line ) {
			$parent = $line['product_id'];
			if ( has_term( $slug, 'product_cat', $parent ) ) {
				$lines[] = array( 'price' => (float) $line['data']->get_price(), 'qty' => (int) $line['quantity'] );
			}
		}
		return $lines;
	}

	public function apply( \WC_Cart $cart ): void {
		$r = $this->engine()->calculate( $this->eligible( $cart ) );
		if ( $r['discount'] > 0 ) {
			$cart->add_fee(
				/* translators: 1: units 2: percent */
				sprintf( __( 'Mix & match: %1$d plants, %2$s%% off', 'rootbound-core' ), $r['units'], wc_format_localized_decimal( $r['pct'] ) ),
				-$r['discount'],
				false
			);
		}
	}
