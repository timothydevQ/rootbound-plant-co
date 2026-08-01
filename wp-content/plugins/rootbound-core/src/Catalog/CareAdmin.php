<?php
/**
 * "Plant care" fields on the product edit screen (Product data → Plant care tab) + shared loader.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Catalog;

defined( 'ABSPATH' ) || exit;

final class CareAdmin {

	public const META         = '_rb_care';
	public const RESTRICT_META = '_rb_restricted_states';

	public function register(): void {
		add_filter( 'woocommerce_product_data_tabs', array( $this, 'tab' ) );
		add_action( 'woocommerce_product_data_panels', array( $this, 'panel' ) );
		add_action( 'woocommerce_admin_process_product_object', array( $this, 'save' ) );
	}

	/** Profile for a product or variation (variations inherit the parent's care data, override pot size). */
	public static function profile( \WC_Product $product ): ?CareProfile {
		$parent_id = $product->get_parent_id() ?: $product->get_id();
		$data      = get_post_meta( $parent_id, self::META, true );
		if ( ! is_array( $data ) ) {
			return null;
