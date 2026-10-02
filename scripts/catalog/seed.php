<?php
/**
 * Seeds (or updates) the sample catalog from scripts/catalog/products.php.
 *
 * Run with: wp eval-file /scripts/catalog/seed.php
 *
 * Idempotent: products are matched by SKU and updated in place, categories by slug, and
 * photos are imported once (tracked by the `_rb_catalog_image` attachment meta). Stock is set
 * only when a product or variation is first created, so re-running never resets live stock.
 *
 * @package RootboundPlantCo
 */

defined( 'ABSPATH' ) || exit;

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$catalog   = require __DIR__ . '/products.php';
$image_dir = __DIR__ . '/images';

/**
 * Imports a catalog photo once and returns its attachment ID.
 */
$rb_image = static function ( string $name ) use ( $image_dir ): int {
	$found = get_posts(
		array(
			'post_type'   => 'attachment',
			'post_status' => 'inherit',
			'meta_key'    => '_rb_catalog_image', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'  => $name, // phpcs:ignore WordPress.DB.SlowDBQuery
			'fields'      => 'ids',
			'numberposts' => 1,
		)
	);
	if ( $found ) {
		return (int) $found[0];
	}
	$source = "{$image_dir}/{$name}.jpg";
	if ( ! is_readable( $source ) ) {
		WP_CLI::warning( "Missing image {$source}" );
		return 0;
	}
	// media_handle_sideload() moves the file, so hand it a temporary copy.
	$tmp = wp_tempnam( $name );
	copy( $source, $tmp );
	$id = media_handle_sideload(
		array(
			'name'     => "{$name}.jpg",
			'tmp_name' => $tmp,
		),
		0
	);
	if ( is_wp_error( $id ) ) {
		WP_CLI::warning( "Image {$name}: " . $id->get_error_message() );
		return 0;
	}
	update_post_meta( $id, '_rb_catalog_image', $name );
	return (int) $id;
};

/* ---------------------------------------------------------------- Categories */

$cat_ids = array();
$order   = 0;
foreach ( $catalog['categories'] as $slug => $cat ) {
	$term = get_term_by( 'slug', $slug, 'product_cat' );
	$args = array(
		'name'        => $cat['name'],
		'slug'        => $slug,
		'description' => $cat['description'],
	);
	$res  = $term ? wp_update_term( $term->term_id, 'product_cat', $args ) : wp_insert_term( $cat['name'], 'product_cat', $args );
	if ( is_wp_error( $res ) ) {
		WP_CLI::error( "Category {$slug}: " . $res->get_error_message() );
	}
	$cat_ids[ $slug ] = (int) $res['term_id'];
	update_term_meta( $cat_ids[ $slug ], 'order', $order++ );
}

/* ---------------------------------------------------------------- Products */

$ids = array();
foreach ( $catalog['products'] as $p ) {
	$is_variable = ! empty( $p['variations'] );
	$existing_id = wc_get_product_id_by_sku( $p['sku'] );
	$product     = $existing_id ? wc_get_product( $existing_id ) : null;

	if ( ! $product || ( $is_variable && ! $product->is_type( 'variable' ) ) ) {
		$product = $is_variable ? new WC_Product_Variable() : new WC_Product_Simple();
		$product->set_sku( $p['sku'] );
	}

	$care    = $p['care'] ?? null;
	$pot     = $care ? (int) $care[4] : 0;
	$virtual = ! empty( $p['virtual'] );

	$product->set_name( $p['name'] );
	$product->set_status( 'publish' );
	$product->set_catalog_visibility( 'visible' );
	$product->set_short_description( $p['short'] );
	$product->set_description( $p['description'] );
	$product->set_category_ids( array_map( static fn( $s ) => $cat_ids[ $s ], $p['categories'] ) );
	$product->set_featured( ! empty( $p['featured'] ) );
	$product->set_virtual( $virtual );

	if ( ! $virtual ) {
		// Plants: shipping box is the pot plus 2" each side, twice the pot height plus foliage room.
		[ $length, $width, $height ] = isset( $p['dims'] ) ? explode( 'x', $p['dims'] ) : array( $pot + 2, $pot + 2, $pot * 2 + 4 );
		$product->set_length( (string) $length );
		$product->set_width( (string) $width );
		$product->set_height( (string) $height );
		if ( ! $is_variable ) {
			$product->set_weight( $p['weight'] ?? (string) max( 1, round( $pot * $pot / 9, 1 ) ) );
		}
	}

	// Visible, non-variation attributes are listed in the "Details" tab.
	$attributes = array();
	$position   = 0;
	if ( $is_variable ) {
		$attr = new WC_Product_Attribute();
		$attr->set_name( $p['variations']['attribute'] );
		$attr->set_options( array_keys( $p['variations']['options'] ) );
		$attr->set_visible( true );
		$attr->set_variation( true );
		$attr->set_position( $position++ );
		$attributes[] = $attr;
	}
	$specs = $p['specs'] ?? array();
	if ( isset( $p['botanical'] ) ) {
		$specs = array(
			'Botanical name' => $p['botanical'],
			'Mature size'    => $p['height'],
		) + $specs;
	}
	if ( $pot && ! $is_variable ) {
		$specs['Pot size'] = $pot . '" grower pot';
	}
	foreach ( $specs as $label => $value ) {
		$attr = new WC_Product_Attribute();
		$attr->set_name( $label );
		$attr->set_options( array( $value ) );
		$attr->set_visible( true );
		$attr->set_variation( false );
		$attr->set_position( $position++ );
		$attributes[] = $attr;
	}
	$product->set_attributes( $attributes );

	if ( ! $is_variable ) {
		$product->set_regular_price( $p['price'] );
		$product->set_manage_stock( true );
		if ( ! $existing_id ) {
			$product->set_stock_quantity( $p['stock'] );
		}
	}

	$images = array_values( array_filter( array_map( $rb_image, $p['images'] ) ) );
	if ( $images ) {
		$product->set_image_id( array_shift( $images ) );
		$product->set_gallery_image_ids( $images );
	}

	$pid = $product->save();

	// Plugin meta: care profile, shipping restrictions, gift card flag.
	if ( $care ) {
		[ $light, $water, $difficulty, $pet_safe, $pot_inches, $humidity ] = $care;
		update_post_meta( $pid, '_rb_care', compact( 'light', 'water', 'difficulty', 'pet_safe', 'pot_inches', 'humidity' ) );
	} else {
		delete_post_meta( $pid, '_rb_care' );
	}
	if ( ! empty( $p['restricted'] ) ) {
		update_post_meta( $pid, '_rb_restricted_states', $p['restricted'] );
	} else {
		delete_post_meta( $pid, '_rb_restricted_states' );
	}
	if ( ! empty( $p['giftcard'] ) ) {
		update_post_meta( $pid, '_rb_is_giftcard', 'yes' );
	}

	if ( $is_variable ) {
		$attr_key = sanitize_title( $p['variations']['attribute'] );
		$have     = array();
		foreach ( $product->get_children() as $child_id ) {
			$child = wc_get_product( $child_id );
			if ( $child ) {
				$have[ (string) $child->get_attribute( $attr_key ) ] = $child;
			}
		}
		foreach ( $p['variations']['options'] as $option => $v ) {
			$variation = $have[ $option ] ?? new WC_Product_Variation();
			$variation->set_parent_id( $pid );
			$variation->set_attributes( array( $attr_key => $option ) );
			$variation->set_regular_price( $v['price'] );
			$variation->set_virtual( $virtual );
			if ( isset( $v['weight'] ) ) {
				$variation->set_weight( $v['weight'] );
			}
			if ( ! isset( $have[ $option ] ) ) {
				// e.g. RB-MONSTERA-6, RB-GIFTCARD-50.
				$variation->set_sku( $p['sku'] . '-' . preg_replace( '/[^0-9A-Za-z]/', '', str_replace( ' in', '', $option ) ) );
				if ( isset( $v['stock'] ) ) {
					$variation->set_manage_stock( true );
					$variation->set_stock_quantity( $v['stock'] );
				}
			}
			$variation->save();
		}
		WC_Product_Variable::sync( $pid );
	}

	$ids[ $p['sku'] ] = $pid;
	WP_CLI::log( sprintf( '  %s %s', $existing_id ? '~' : '+', $p['name'] ) );
}

/* ---------------------------------------------------------------- Relationships */

$map = static fn( array $skus ) => array_values( array_filter( array_map( static fn( $s ) => $ids[ $s ] ?? 0, $skus ) ) );
foreach ( $catalog['links'] as $sku => [ $cross, $up ] ) {
	$product = wc_get_product( $ids[ $sku ] );
	$product->set_cross_sell_ids( $map( $cross ) );
	$product->set_upsell_ids( $map( $up ) );
	$product->save();
}

/* ---------------------------------------------------------------- Retired products */

foreach ( $catalog['retired'] as $sku ) {
	$id = wc_get_product_id_by_sku( $sku );
	if ( $id ) {
		$old = wc_get_product( $id );
		$old->set_status( 'draft' );
		$old->save();
		WP_CLI::log( "  - {$sku} (retired, now draft)" );
	}
}

/* ---------------------------------------------------------------- Category and site images */

foreach ( $catalog['categories'] as $slug => $cat ) {
	$thumb = $rb_image( $cat['image'] );
	if ( $thumb ) {
		update_term_meta( $cat_ids[ $slug ], 'thumbnail_id', $thumb );
	}
}

$site_images = array();
foreach ( $catalog['site'] as $name ) {
	$site_images[ $name ] = $rb_image( $name );
}
update_option( 'rootbound_site_images', $site_images, false );

// Invalidate the Plant Finder's cached recommendations.
update_option( 'rootbound_catalog_version', time() );
wc_delete_product_transients();
WP_CLI::success( sprintf( 'Catalog seeded: %d products in %d categories.', count( $ids ), count( $cat_ids ) ) );
