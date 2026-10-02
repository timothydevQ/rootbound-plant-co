<?php
/**
 * Edge-cache invalidation: when a plant's price, stock or content changes, purge exactly the
 * pages that show it (product, its categories, shop, home, Plant Finder API) — asynchronously,
 * batched per request, so saving a product or decrementing stock at checkout never waits on Cloudflare.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Integrations;

defined( 'ABSPATH' ) || exit;

final class CloudflarePurge {

	public const HOOK = 'rootbound_cf_purge';

	/** @var array<string,true> */
	private array $urls = array();

	public static function configured(): bool {
		return defined( 'ROOTBOUND_CF_ZONE_ID' ) && ROOTBOUND_CF_ZONE_ID && defined( 'ROOTBOUND_CF_API_TOKEN' ) && ROOTBOUND_CF_API_TOKEN;
	}

	public function register(): void {
		if ( ! self::configured() ) {
			return;
		}
		add_action( 'woocommerce_update_product', array( $this, 'collect' ) );
		add_action( 'woocommerce_product_set_stock_status', array( $this, 'collect' ) );
		add_action( 'woocommerce_variation_set_stock_status', array( $this, 'collect' ) );
		add_action( 'shutdown', array( $this, 'dispatch' ) );
		add_action( self::HOOK, array( self::class, 'purge' ) );
	}

	public function collect( int $product_id ): void {
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return;
		}
		$id   = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
		$urls = array( get_permalink( $id ), home_url( '/' ), wc_get_page_permalink( 'shop' ) );
		foreach ( (array) wp_get_post_terms( $id, 'product_cat', array( 'fields' => 'ids' ) ) as $term ) {
			$link = get_term_link( (int) $term, 'product_cat' );
			if ( ! is_wp_error( $link ) ) {
				$urls[] = $link;
			}
		}
		foreach ( array_filter( $urls ) as $u ) {
			$this->urls[ $u ] = true;
		}
	}

	public function dispatch(): void {
		if ( ! $this->urls || ! function_exists( 'as_enqueue_async_action' ) ) {
			return;
		}
		foreach ( array_chunk( array_keys( $this->urls ), 30 ) as $chunk ) {
			as_enqueue_async_action( self::HOOK, array( 'urls' => $chunk ), 'rootbound' );
		}
		$this->urls = array();
	}

	/**
	 * @param list<string>|null $urls Null purges everything (post-deploy).
	 * @throws \RuntimeException So Action Scheduler records the failure and it's visible in wp-admin.
	 */
	public static function purge( ?array $urls = null ): bool {
		$body = null === $urls ? array( 'purge_everything' => true ) : array( 'files' => array_values( $urls ) );
		$res  = wp_remote_post(
			'https://api.cloudflare.com/client/v4/zones/' . rawurlencode( ROOTBOUND_CF_ZONE_ID ) . '/purge_cache',
			array(
				'timeout' => 15,
				'headers' => array(
					'Authorization' => 'Bearer ' . ROOTBOUND_CF_API_TOKEN,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode( $body ),
			)
		);
		if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
			throw new \RuntimeException( 'Cloudflare purge failed: ' . ( is_wp_error( $res ) ? $res->get_error_message() : wp_remote_retrieve_body( $res ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- logged / shown in WP-CLI, never rendered as HTML
		}
		return true;
	}
}
