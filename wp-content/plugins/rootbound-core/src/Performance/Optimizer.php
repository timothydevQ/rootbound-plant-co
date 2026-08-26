<?php
/**
 * Performance tuning for a WooCommerce + Elementor catalog with heavy plant photography.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Performance;

defined( 'ABSPATH' ) || exit;

final class Optimizer {

	public function register(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'trim' ), 99 );
		add_action( 'wp_head', array( $this, 'preload_hero' ), 2 );
		add_filter( 'wp_get_attachment_image_attributes', array( $this, 'image_priority' ), 10, 2 );
		add_filter( 'heartbeat_settings', static fn( array $s ) => array_merge( $s, array( 'interval' => 60 ) ) );
		add_filter( 'action_scheduler_retention_period', static fn() => 7 * DAY_IN_SECONDS );
		add_filter( 'big_image_size_threshold', static fn() => 2048 ); // plant photos straight off a camera are huge
		add_filter( 'wp_editor_set_quality', static fn() => 78 );
		add_filter( 'image_editor_output_format', array( $this, 'webp' ) );
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
	}

	private function is_shop(): bool {
		if ( ! function_exists( 'is_woocommerce' ) ) {
			return false;
		}
		if ( is_woocommerce() || is_cart() || is_checkout() || is_account_page() ) {
			return true;
		}
		$post = get_post();
		return $post && ( has_shortcode( $post->post_content, 'rootbound_plant_finder' ) || str_contains( (string) get_post_meta( $post->ID, '_elementor_data', true ), 'woocommerce' ) );
	}

	public function trim(): void {
		if ( is_admin() || $this->is_shop() ) {
			return;
		}
		wp_dequeue_script( 'wc-cart-fragments' ); // uncached AJAX on every blog view
		foreach ( array( 'woocommerce-general', 'woocommerce-layout', 'woocommerce-smallscreen', 'wc-blocks-style' ) as $h ) {
			wp_dequeue_style( $h );
		}
		foreach ( array( 'woocommerce', 'wc-add-to-cart', 'sourcebuster-js', 'wc-order-attribution' ) as $h ) {
			wp_dequeue_script( $h );
		}
	}

	public function preload_hero(): void {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}
		$product = wc_get_product( get_queried_object_id() );
		$id      = $product ? (int) $product->get_image_id() : 0;
		if ( $id && ( $src = wp_get_attachment_image_url( $id, 'woocommerce_single' ) ) ) { // phpcs:ignore Generic.CodeAnalysis.AssignmentInCondition
			$srcset = (string) wp_get_attachment_image_srcset( $id, 'woocommerce_single' );
			printf( '<link rel="preload" as="image" href="%s" imagesrcset="%s" imagesizes="(max-width: 768px) 100vw, 50vw" fetchpriority="high">' . "\n", esc_url( $src ), esc_attr( $srcset ) );
		}
	}

	/**
	 * @param array<string,string> $attr
	 * @param \WP_Post             $attachment
	 */
	public function image_priority( array $attr, $attachment ): array {
		if ( function_exists( 'is_product' ) && is_product() ) {
			$product = wc_get_product( get_queried_object_id() );
			if ( $product && (int) $product->get_image_id() === (int) $attachment->ID ) {
				$attr['fetchpriority'] = 'high';
				$attr['loading']       = 'eager';
			}
		}
		return $attr;
	}

	/**
	 * New JPEG/PNG uploads also get WebP sub-sizes (WordPress 6.1+ image_editor_output_format).
	 *
	 * @param array<string,string> $formats
	 */
	public function webp( array $formats ): array {
		if ( wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) ) ) {
			$formats['image/jpeg'] = 'image/webp';
			$formats['image/png']  = 'image/webp';
		}
		return $formats;
	}
}
