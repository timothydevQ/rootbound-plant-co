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
		$manifest = is_readable( $file ) ? (array) json_decode( (string) file_get_contents( $file ), true ) : array();
	}
	if ( isset( $manifest[ $entry ] ) ) {
		return ROOTBOUND_THEME_URI . '/dist/' . $manifest[ $entry ];
	}
	// CSS can load unbuilt; JS uses ES module imports and must be bundled (`npm run build`).
	return str_ends_with( $entry, '.css' ) && is_readable( ROOTBOUND_THEME_DIR . '/src/' . $entry )
		? ROOTBOUND_THEME_URI . '/src/' . $entry
		: null;
}
