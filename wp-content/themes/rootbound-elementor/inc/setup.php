<?php
/**
 * Theme supports, menus, favicon and the site-wide ship-window bar.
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
				'product_grid'          => array(
					'default_columns' => 4,
					'default_rows'    => 4,
					'min_columns'     => 2,
					'max_columns'     => 5,
				),
			)
		);
		add_theme_support( 'wc-product-gallery-zoom' );
		add_theme_support( 'wc-product-gallery-lightbox' );
		add_theme_support( 'wc-product-gallery-slider' );
		add_theme_support( 'responsive-embeds' );

		register_nav_menus(
			array(
				'rootbound-primary'        => __( 'Primary navigation', 'rootbound-elementor' ),
				'rootbound-footer-help'    => __( 'Footer: Help', 'rootbound-elementor' ),
				'rootbound-footer-company' => __( 'Footer: Company', 'rootbound-elementor' ),
			)
		);

		// Plants are tall: portrait 4:5 thumbnails show the whole plant without layout shift.
		add_filter(
			'woocommerce_get_image_size_thumbnail',
			static fn() => array(
				'width'  => 600,
				'height' => 750,
				'crop'   => 1,
			)
		);
	},
	20
);

// The header and footer come from this theme's template-parts/ (which override Hello's).
// An Elementor Pro Theme Builder header/footer, if one is published, still takes precedence.
add_filter( 'hello_elementor_header_footer', '__return_true' );

// Keep Hello's reset.css but drop its own header/footer styles: this theme provides its own.
add_filter( 'hello_elementor_enqueue_theme_style', '__return_false' );
add_action(
	'wp_enqueue_scripts',
	static function (): void {
		wp_dequeue_style( 'hello-elementor-header-footer' );
	},
	20
);

// The homepage renders its own hero, so hide the page title there.
add_filter(
	'hello_elementor_page_title',
	static fn( bool $show ): bool => $show && ! is_front_page(),
	20
);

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

// Theme favicon, unless a Site Icon has been set in the Customizer (WordPress prints that one).
add_action(
	'wp_head',
	static function (): void {
		if ( has_site_icon() ) {
			return;
		}
		$base = ROOTBOUND_THEME_URI . '/assets/icons/';
		printf( '<link rel="icon" href="%s" type="image/svg+xml">' . "\n", esc_url( $base . 'favicon.svg' ) );
		printf( '<link rel="icon" href="%s" type="image/png" sizes="32x32">' . "\n", esc_url( $base . 'favicon-32.png' ) );
		printf( '<link rel="apple-touch-icon" href="%s">' . "\n", esc_url( $base . 'apple-touch-icon.png' ) );
	},
	5
);
