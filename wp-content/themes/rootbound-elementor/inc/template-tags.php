<?php
/**
 * Small template helpers: inline SVG icons, site imagery and page links.
 *
 * @package RootboundElementor
 */

defined( 'ABSPATH' ) || exit;

/**
 * Returns an inline SVG icon (24×24 viewBox, stroke-based, inherits currentColor).
 *
 * @param string $name Icon name.
 * @param int    $size Rendered size in px.
 */
function rootbound_icon( string $name, int $size = 22 ): string {
	$paths = array(
		'search'  => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
		'user'    => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/>',
		'menu'    => '<path d="M3 6h18M3 12h18M3 18h18"/>',
		'close'   => '<path d="M6 6l12 12M18 6 6 18"/>',
		'arrow'   => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'truck'   => '<path d="M3 6h11v10H3zM14 10h4l3 3v3h-7"/><circle cx="7" cy="18" r="2"/><circle cx="17" cy="18" r="2"/>',
		'shield'  => '<path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6l-8-3Z"/><path d="m9 12 2 2 4-4"/>',
		'leaf'    => '<path d="M5 19c0-8 6-14 15-14 0 9-6 15-14 15"/><path d="M5 19 13 11"/>',
		'paw'     => '<circle cx="5.5" cy="10" r="1.8"/><circle cx="9.5" cy="5.5" r="1.8"/><circle cx="14.5" cy="5.5" r="1.8"/><circle cx="18.5" cy="10" r="1.8"/><path d="M12 11c-3 0-6 4.5-6 7 0 2 1.6 3 3 3 1.2 0 2-.6 3-.6s1.8.6 3 .6c1.4 0 3-1 3-3 0-2.5-3-7-6-7Z"/>',
		'sun'     => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
		'drop'    => '<path d="M12 3s6 6.5 6 11a6 6 0 0 1-12 0c0-4.5 6-11 6-11Z"/>',
		'sprout'  => '<path d="M12 21v-9"/><path d="M12 14c-4.5 0-7-2.8-7-7 4.4 0 7 2.6 7 7Z"/><path d="M12 11c0-4.8 2.8-7.8 7.8-7.8 0 4.8-3 7.8-7.8 7.8Z"/>',
		'chevron' => '<path d="m9 6 6 6-6 6"/>',
	);
	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}
	return sprintf(
		'<svg class="rb-icon rb-icon--%1$s" width="%2$d" height="%2$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%3$s</svg>',
		esc_attr( $name ),
		$size,
		$paths[ $name ] // Static markup defined above.
	);
}

/**
 * Attachment ID of a site image imported by the catalog seeder (homepage hero, story band).
 *
 * @param string $key Image key, e.g. 'hero-living-room'.
 */
function rootbound_site_image_id( string $key ): int {
	$images = (array) get_option( 'rootbound_site_images', array() );
	return (int) ( $images[ $key ] ?? 0 );
}

/**
 * Prints a site image as a responsive <img>, or nothing if it has not been imported.
 *
 * @param string $key  Image key.
 * @param string $size Registered image size.
 * @param array  $attr Extra attributes for wp_get_attachment_image().
 */
function rootbound_site_image( string $key, string $size = 'full', array $attr = array() ): void {
	$id = rootbound_site_image_id( $key );
	if ( $id ) {
		echo wp_get_attachment_image( $id, $size, false, $attr );
	}
}

/**
 * URL of a page by slug, falling back to the home URL if it does not exist.
 *
 * @param string $slug Page slug.
 */
function rootbound_page_url( string $slug ): string {
	$page = get_page_by_path( $slug );
	return $page ? (string) get_permalink( $page ) : home_url( '/' );
}

/**
 * Top-level product categories in catalog order (the `order` term meta set by the seeder).
 *
 * @return WP_Term[]
 */
function rootbound_product_categories(): array {
	if ( ! taxonomy_exists( 'product_cat' ) ) {
		return array();
	}
	$terms = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'parent'     => 0,
			'hide_empty' => true,
			'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
			'orderby'    => 'meta_value_num',
			'meta_key'   => 'order', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- small, cached taxonomy.
		)
	);
	return is_array( $terms ) ? $terms : array();
}
