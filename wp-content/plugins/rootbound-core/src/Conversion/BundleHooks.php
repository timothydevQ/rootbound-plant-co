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
