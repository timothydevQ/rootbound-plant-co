<?php
/**
 * Plant Finder: REST endpoint + shortcode.
 *
 *   GET /wp-json/rootbound/v1/plant-finder?light=medium&pets=1&experience=beginner&away=0
 *
 * Results are cached per answer-set and catalog version (busts when any product is saved), sent
 * with `Cache-Control: public, s-maxage=600` so Cloudflare can serve repeat quiz answers from the
 * edge, and rate limited per IP.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Catalog;

use Rootbound\Core\Security\Hardening;
use Rootbound\Core\Security\RateLimiter;
use Rootbound\Core\Security\TransientStore;

defined( 'ABSPATH' ) || exit;

final class PlantFinderController {

	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
		add_shortcode( 'rootbound_plant_finder', array( $this, 'shortcode' ) );
		add_action( 'woocommerce_update_product', static fn() => update_option( 'rootbound_catalog_version', time() ) );
		add_action( 'woocommerce_product_set_stock_status', static fn() => update_option( 'rootbound_catalog_version', time() ) );
	}

	public function routes(): void {
		register_rest_route(
			'rootbound/v1',
			'/plant-finder',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'handle' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'light'      => array( 'required' => true, 'enum' => CareProfile::LIGHT ),
					'experience' => array( 'required' => true, 'enum' => array( 'beginner', 'some', 'expert' ) ),
					'pets'       => array( 'type' => 'boolean', 'default' => false ),
					'away'       => array( 'type' => 'boolean', 'default' => false ),
				),
			)
		);
	}

	public function handle( \WP_REST_Request $req ): \WP_REST_Response {
		$limiter = new RateLimiter( new TransientStore(), 20, 0.5 );
		if ( ! $limiter->attempt( 'finder|' . Hardening::client_ip() ) ) {
			return new \WP_REST_Response( array( 'message' => 'Too many requests' ), 429, array( 'Retry-After' => (string) $limiter->retry_after( 'finder|' . Hardening::client_ip() ) ) );
		}

		$answers = array(
			'light'      => (string) $req['light'],
			'experience' => (string) $req['experience'],
			'pets'       => (bool) $req['pets'],
			'away'       => (bool) $req['away'],
		);
		$key  = 'rb_finder_' . md5( wp_json_encode( $answers ) . get_option( 'rootbound_catalog_version', 0 ) );
		$data = get_transient( $key );

		if ( ! is_array( $data ) ) {
			$catalog = array();
			$ids     = wc_get_products( array( 'status' => 'publish', 'stock_status' => 'instock', 'limit' => 300, 'return' => 'ids' ) );
			foreach ( $ids as $id ) {
				$product = wc_get_product( $id );
				$profile = $product ? CareAdmin::profile( $product ) : null;
				if ( $profile ) {
					$catalog[ $id ] = $profile;
				}
			}
			$data = array();
			foreach ( ( new PlantFinder() )->recommend( $catalog, $answers, 3 ) as $rec ) {
				$p      = wc_get_product( $rec['id'] );
				$data[] = array(
					'id'         => $rec['id'],
					'name'       => $p->get_name(),
