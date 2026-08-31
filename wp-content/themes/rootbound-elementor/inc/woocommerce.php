<?php
/**
 * WooCommerce presentation for a plant shop: care tab, catalog badges, pot-size swatches,
 * "shop by need" chips, and a calmer, photo-first product page.
 *
 * @package RootboundElementor
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WooCommerce' ) ) {
	return;
}

/** Care profile for the given (or current loop) product, if the Rootbound plugin is active. */
function rootbound_care( ?WC_Product $for = null ): ?\Rootbound\Core\Catalog\CareProfile {
	if ( ! $for ) {
		global $product;
		$for = $product instanceof WC_Product ? $product : null;
	}
	return ( $for && class_exists( \Rootbound\Core\Catalog\CareAdmin::class ) ) ? \Rootbound\Core\Catalog\CareAdmin::profile( $for ) : null;
}

/* ---------- Product page ---------- */
