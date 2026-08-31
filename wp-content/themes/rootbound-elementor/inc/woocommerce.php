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

// "Care guide" is the first tab: it's what people actually want to know before buying a plant.
add_filter(
	'woocommerce_product_tabs',
	static function ( array $tabs ): array {
		if ( rootbound_care() ) {
			$tabs['care'] = array(
				'title'    => __( 'Care guide', 'rootbound-elementor' ),
				'priority' => 5,
				'callback' => static fn() => get_template_part( 'template-parts/care-guide', null, array( 'care' => rootbound_care() ) ),
			);
		}
		if ( isset( $tabs['additional_information'] ) ) {
			unset( $tabs['additional_information'] ); // weight/dimensions of a shipping box aren't useful to shoppers
		}
		return $tabs;
	}
);

// Badges under the title.
add_action(
	'woocommerce_single_product_summary',
	static function (): void {
		get_template_part( 'template-parts/badges', null, array( 'care' => rootbound_care() ) );
	},
	7
);
