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
