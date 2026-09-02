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

// Swap SKU/category meta for nothing — it's noise in the buy box.
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40 );

/**
 * Pot-size swatches: render buttons alongside the (visually hidden) native select. JS keeps them
 * in sync, so WooCommerce's variation logic, stock rules and price updates still drive everything.
 */
add_filter(
	'woocommerce_dropdown_variation_attribute_options_html',
	static function ( string $html, array $args ): string {
		$name = wc_attribute_label( $args['attribute'] );
		if ( ! preg_match( '/pot|size|amount/i', $name ) || empty( $args['options'] ) ) {
			return $html;
		}
		$buttons = '';
		foreach ( $args['options'] as $option ) {
			$buttons .= sprintf(
				'<button type="button" class="rb-swatch" data-value="%1$s" aria-pressed="%2$s">%3$s</button>',
				esc_attr( $option ),
				$args['selected'] === $option ? 'true' : 'false',
				esc_html( $option )
			);
		}
		return '<div class="rb-swatches" role="group" aria-label="' . esc_attr( $name ) . '">' . $buttons . '</div><div class="rb-swatches__native">' . $html . '</div>';
	},
	10,
	2
);

/* ---------- Catalog ---------- */

add_filter( 'loop_shop_per_page', static fn() => 24 );

// Care badges on product cards.
add_action(
	'woocommerce_after_shop_loop_item_title',
	static function (): void {
		$care = rootbound_care();
		if ( $care ) {
			echo '<ul class="rb-card-badges">';
			foreach ( array_slice( $care->badges(), 0, 2 ) as $b ) {
				echo '<li class="rb-badge rb-badge--' . esc_attr( $b['key'] ) . '">' . esc_html( $b['label'] ) . '</li>';
			}
			echo '</ul>';
		}
	},
	4
);

// "Shop by need" chips above the grid — people shop by problem ("I have a cat"), not by Latin name.
add_action(
	'woocommerce_before_shop_loop',
	static function (): void {
		$chips = array(
			'pet-safe'        => __( 'Safe for pets', 'rootbound-elementor' ),
			'bundle-eligible' => __( 'Mix & match deals', 'rootbound-elementor' ),
			'trees'           => __( 'Statement trees', 'rootbound-elementor' ),
			'gifts'           => __( 'Gifts', 'rootbound-elementor' ),
		);
		echo '<nav class="rb-need-chips" aria-label="' . esc_attr__( 'Shop by need', 'rootbound-elementor' ) . '">';
		foreach ( $chips as $slug => $label ) {
			$term = get_term_by( 'slug', $slug, 'product_cat' );
			if ( $term ) {
				$current = is_product_category( $slug ) ? ' aria-current="page"' : '';
				echo '<a class="rb-need"' . $current . ' href="' . esc_url( get_term_link( $term ) ) . '">' . esc_html( $label ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput -- $current is a literal
			}
		}
		echo '<a class="rb-need rb-need--finder" href="' . esc_url( home_url( '/plant-finder/' ) ) . '">' . esc_html__( 'Help me choose', 'rootbound-elementor' ) . '</a>';
		echo '</nav>';
	},
	5
);

// First row of images loads eagerly for LCP; the rest stay lazy.
add_filter(
	'woocommerce_product_get_image',
	static function ( string $html ): string {
		static $n = 0;
		if ( is_admin() || ! ( is_shop() || is_product_taxonomy() ) ) {
			return $html;
		}
		return ++$n <= 4 ? str_replace( 'loading="lazy"', 'loading="eager"', $html ) : $html;
	}
);

/* ---------- Cart link fragment ---------- */

function rootbound_cart_link(): string {
	$count = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
	return sprintf(
		'<a class="rb-cart-link" href="%1$s" aria-label="%2$s"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 8h14l-1.2 11.1a2 2 0 0 1-2 1.9H8.2a2 2 0 0 1-2-1.9L5 8Z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></svg><span class="rb-cart-count"%3$s>%4$d</span></a>',
		esc_url( wc_get_cart_url() ),
		/* translators: %d: count */
		esc_attr( sprintf( _n( 'Cart, %d item', 'Cart, %d items', $count, 'rootbound-elementor' ), $count ) ),
		$count ? '' : ' hidden',
		$count
	);
}
add_shortcode( 'rootbound_cart_link', 'rootbound_cart_link' );
add_filter(
	'woocommerce_add_to_cart_fragments',
	static function ( array $f ): array {
		$f['a.rb-cart-link'] = rootbound_cart_link();
		return $f;
	}
);
