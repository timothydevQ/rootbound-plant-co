<?php
/**
 * Loads content-hashed assets from dist/manifest.json (built by esbuild).
 *
 * @package RootboundElementor
 */

defined( 'ABSPATH' ) || exit;

/**
 * @return string|null URL of a built asset, or the unbuilt CSS as a dev fallback.
 */
function rootbound_asset( string $entry ): ?string {
	static $manifest = null;
	if ( null === $manifest ) {
		$file     = ROOTBOUND_THEME_DIR . '/dist/manifest.json';
		$manifest = is_readable( $file ) ? (array) json_decode( (string) file_get_contents( $file ), true ) : array(); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local theme file
	}
	if ( isset( $manifest[ $entry ] ) ) {
		return ROOTBOUND_THEME_URI . '/dist/' . $manifest[ $entry ];
	}
	// CSS can load unbuilt; JS uses ES module imports and must be bundled (`npm run build`).
	return str_ends_with( $entry, '.css' ) && is_readable( ROOTBOUND_THEME_DIR . '/src/' . $entry )
		? ROOTBOUND_THEME_URI . '/src/' . $entry
		: null;
}

add_action(
	'wp_enqueue_scripts',
	static function (): void {
		wp_enqueue_style( 'hello-elementor', get_template_directory_uri() . '/style.css', array(), wp_get_theme( 'hello-elementor' )->get( 'Version' ) );
		$css = rootbound_asset( 'css/main.css' );
		if ( $css ) {
			wp_enqueue_style( 'rootbound-theme', $css, array( 'hello-elementor' ), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- hashed filename
		}
		$js = rootbound_asset( 'js/main.js' );
		if ( $js ) {
			wp_enqueue_script(
				'rootbound-theme',
				$js,
				array(),
				null, // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- hashed filename
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
			wp_localize_script(
				'rootbound-theme',
				'RootboundTheme',
				array(
					'shipWindow' => esc_url_raw( rest_url( 'rootbound/v1/ship-window' ) ),
					'userState'  => function_exists( 'WC' ) && WC()->customer ? (string) WC()->customer->get_shipping_state() : '',
				)
			);
		}
	},
	20
);

// Self-hosted fonts, no third-party font requests.
add_filter( 'elementor/frontend/print_google_fonts', '__return_false' );
add_action(
	'wp_head',
	static function (): void {
		foreach ( array( 'bricolage-var.woff2', 'instrument-sans-var.woff2' ) as $font ) {
			if ( is_readable( ROOTBOUND_THEME_DIR . '/assets/fonts/' . $font ) ) {
				printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( ROOTBOUND_THEME_URI . '/assets/fonts/' . $font ) );
			}
		}
	},
	1
);
