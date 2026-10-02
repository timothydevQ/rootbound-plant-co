<?php
/**
 * "Plant care" fields on the product edit screen (Product data → Plant care tab) + shared loader.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Catalog;

defined( 'ABSPATH' ) || exit;

final class CareAdmin {

	public const META          = '_rb_care';
	public const RESTRICT_META = '_rb_restricted_states';

	public function register(): void {
		add_filter( 'woocommerce_product_data_tabs', array( $this, 'tab' ) );
		add_action( 'woocommerce_product_data_panels', array( $this, 'panel' ) );
		add_action( 'woocommerce_admin_process_product_object', array( $this, 'save' ) );
	}

	/** Profile for a product or variation (variations inherit the parent's care data, override pot size). */
	public static function profile( \WC_Product $product ): ?CareProfile {
		$parent_id = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
		$data      = get_post_meta( $parent_id, self::META, true );
		if ( ! is_array( $data ) ) {
			return null;
		}
		if ( $product->is_type( 'variation' ) && preg_match( '/(\d+)\s*in/', implode( ' ', $product->get_attributes() ), $m ) ) {
			$data['pot_inches'] = (int) $m[1];
		}
		return CareProfile::from_array( $data );
	}

	/** @return list<string> */
	public static function restricted_states( \WC_Product $product ): array {
		$ids = array_unique( array( $product->get_id(), $product->get_parent_id() ) );
		foreach ( $ids as $id ) {
			$v = $id ? get_post_meta( $id, self::RESTRICT_META, true ) : null;
			if ( is_array( $v ) && $v ) {
				return array_values( array_map( 'strval', $v ) );
			}
		}
		return array();
	}

	/** @param array<string,array<string,mixed>> $tabs */
	public function tab( array $tabs ): array {
		$tabs['rb_care'] = array(
			'label'    => __( 'Plant care', 'rootbound-core' ),
			'target'   => 'rb_care_panel',
			'class'    => array(),
			'priority' => 65,
		);
		return $tabs;
	}

	public function panel(): void {
		global $post;
		$care  = get_post_meta( $post->ID, self::META, true );
		$care  = is_array( $care ) ? $care : array();
		$restr = (array) get_post_meta( $post->ID, self::RESTRICT_META, true );
		echo '<div id="rb_care_panel" class="panel woocommerce_options_panel"><div class="options_group">';
		wp_nonce_field( 'rb_care_save', 'rb_care_nonce' );
		woocommerce_wp_select(
			array(
				'id'      => 'rb_light',
				'label'   => __( 'Light', 'rootbound-core' ),
				'value'   => $care['light'] ?? 'medium',
				'options' => array_combine( CareProfile::LIGHT, array_map( 'ucfirst', CareProfile::LIGHT ) ),
			)
		);
		woocommerce_wp_select(
			array(
				'id'      => 'rb_water',
				'label'   => __( 'Water', 'rootbound-core' ),
				'value'   => $care['water'] ?? 'medium',
				'options' => array_combine( CareProfile::WATER, array_map( 'ucfirst', CareProfile::WATER ) ),
			)
		);
		woocommerce_wp_select(
			array(
				'id'      => 'rb_humidity',
				'label'   => __( 'Humidity', 'rootbound-core' ),
				'value'   => $care['humidity'] ?? 'medium',
				'options' => array_combine( CareProfile::HUMIDITY, array_map( 'ucfirst', CareProfile::HUMIDITY ) ),
			)
		);
		woocommerce_wp_select(
			array(
				'id'      => 'rb_difficulty',
				'label'   => __( 'Difficulty', 'rootbound-core' ),
				'value'   => (string) ( $care['difficulty'] ?? 1 ),
				'options' => array(
					'1' => 'Easy',
					'2' => 'Moderate',
					'3' => 'Expert',
				),
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'                => 'rb_pot_inches',
				'label'             => __( 'Pot size (in)', 'rootbound-core' ),
				'type'              => 'number',
				'value'             => (string) ( $care['pot_inches'] ?? 4 ),
				'custom_attributes' => array(
					'min' => 2,
					'max' => 24,
				),
			)
		);
		woocommerce_wp_checkbox(
			array(
				'id'          => 'rb_pet_safe',
				'label'       => __( 'Pet-safe', 'rootbound-core' ),
				'value'       => ! empty( $care['pet_safe'] ) ? 'yes' : 'no',
				'description' => __( 'Only tick if listed non-toxic to cats and dogs (ASPCA).', 'rootbound-core' ),
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'          => 'rb_restricted',
				'label'       => __( 'Cannot ship to', 'rootbound-core' ),
				'value'       => implode( ',', array_filter( $restr ) ),
				'placeholder' => 'CA,AZ,TX',
				'desc_tip'    => true,
				'description' => __( 'Comma-separated state codes blocked by agricultural rules.', 'rootbound-core' ),
			)
		);
		echo '</div></div>';
	}

	public function save( \WC_Product $product ): void {
		if ( ! isset( $_POST['rb_care_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['rb_care_nonce'] ) ), 'rb_care_save' ) ) {
			return;
		}
		$profile = CareProfile::from_array(
			array(
				'light'      => sanitize_key( wp_unslash( $_POST['rb_light'] ?? '' ) ),
				'water'      => sanitize_key( wp_unslash( $_POST['rb_water'] ?? '' ) ),
				'humidity'   => sanitize_key( wp_unslash( $_POST['rb_humidity'] ?? '' ) ),
				'difficulty' => absint( $_POST['rb_difficulty'] ?? 1 ),
				'pot_inches' => absint( $_POST['rb_pot_inches'] ?? 4 ),
				'pet_safe'   => isset( $_POST['rb_pet_safe'] ),
			)
		);
		if ( $profile ) {
			$product->update_meta_data( self::META, $profile->to_array() );
		}
		$states = array_filter( array_map( static fn( $s ) => strtoupper( preg_replace( '/[^A-Za-z]/', '', $s ) ), explode( ',', sanitize_text_field( wp_unslash( $_POST['rb_restricted'] ?? '' ) ) ) ), static fn( $s ) => 2 === strlen( $s ) );
		$product->update_meta_data( self::RESTRICT_META, array_values( $states ) );
		update_option( 'rootbound_catalog_version', time() ); // invalidates Plant Finder cache
	}
}
