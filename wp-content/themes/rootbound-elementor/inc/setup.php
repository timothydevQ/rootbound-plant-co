<?php
/**
 * Theme supports + the site-wide ship-window bar.
 *
 * @package RootboundElementor
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	static function (): void {
		add_theme_support(
			'woocommerce',
			array(
				'thumbnail_image_width' => 600,
				'single_image_width'    => 1100,
				'product_grid'          => array( 'default_columns' => 4, 'default_rows' => 4, 'min_columns' => 2, 'max_columns' => 5 ),
			)
		);
		add_theme_support( 'wc-product-gallery-zoom' );
		add_theme_support( 'wc-product-gallery-lightbox' );
		add_theme_support( 'wc-product-gallery-slider' );
		// Plants are tall: portrait 4:5 thumbnails show the whole plant without layout shift.
		add_filter( 'woocommerce_get_image_size_thumbnail', static fn() => array( 'width' => 600, 'height' => 750, 'crop' => 1 ) );
	},
	20
);

add_filter( 'hello_elementor_header_footer', '__return_true' );

/**
 * Ship-window bar. The HTML is identical for every visitor (so pages stay edge-cacheable);
 * JS fills in the live "order in 2h 10m to ship Tuesday" text from the REST API, using the
 * visitor's state injected by the Cloudflare geo-hint Worker.
 */
add_action(
	'wp_body_open',
	static function (): void {
		get_template_part( 'template-parts/ship-bar' );
	}
);
