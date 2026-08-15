<?php
/**
 * Checkout field rules for a live-plant shop.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Checkout;

use Rootbound\Core\Catalog\CareAdmin;

defined( 'ABSPATH' ) || exit;

final class CheckoutRules {

	public function register(): void {
		add_filter( 'woocommerce_checkout_fields', array( $this, 'fields' ), 20 );
		add_action( 'woocommerce_after_checkout_validation', array( $this, 'validate' ), 20, 2 );
		add_filter( 'woocommerce_order_button_text', static fn() => __( 'Place order — we\'ll pack it with care', 'rootbound-core' ) );
	}

	/**
	 * Email first, company out, phone required (carriers call before leaving a plant outside in bad weather).
	 *
	 * @param array<string,array<string,array<string,mixed>>> $fields
	 */
	public function fields( array $fields ): array {
		unset( $fields['billing']['billing_company'], $fields['shipping']['shipping_company'] );
		if ( isset( $fields['billing']['billing_email'] ) ) {
			$fields['billing']['billing_email']['priority'] = 1;
			$fields['billing']['billing_email']['class']    = array( 'form-row-wide' );
		}
		if ( isset( $fields['billing']['billing_phone'] ) ) {
			$fields['billing']['billing_phone']['required']    = true;
			$fields['billing']['billing_phone']['description'] = __( 'Only used by the carrier if there\'s a delivery problem.', 'rootbound-core' );
		}
		foreach ( array( 'billing', 'shipping' ) as $g ) {
			if ( isset( $fields[ $g ][ "{$g}_address_2" ] ) ) {
				$fields[ $g ][ "{$g}_address_2" ]['label']       = __( 'Apartment, suite, gate code', 'rootbound-core' );
				$fields[ $g ][ "{$g}_address_2" ]['label_class'] = array();
			}
		}
		return $fields;
	}

	/**
	 * @param array<string,mixed> $data
	 */
	public function validate( array $data, \WP_Error $errors ): void {
		if ( ! WC()->cart || ! WC()->cart->needs_shipping() || $this->is_local_pickup() ) {
			return;
		}
		$prefix = ! empty( $data['ship_to_different_address'] ) ? 'shipping' : 'billing';
		$line1  = (string) ( $data[ "{$prefix}_address_1" ] ?? '' );
		$line2  = (string) ( $data[ "{$prefix}_address_2" ] ?? '' );
		$zip    = (string) ( $data[ "{$prefix}_postcode" ] ?? '' );
