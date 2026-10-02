<?php
/**
 * Checkout-time shipping rules: state restrictions, climate notes and winter-hold consent.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Shipping;

use Rootbound\Core\Catalog\CareAdmin;
use Rootbound\Core\Support\Settings;

defined( 'ABSPATH' ) || exit;

final class ShippingHooks {

	public function __construct( private Settings $settings ) {}

	public function register(): void {
		add_action( 'woocommerce_after_checkout_validation', array( $this, 'validate' ), 10, 2 );
		add_action( 'woocommerce_check_cart_items', array( $this, 'cart_notice' ) );
		add_action( 'woocommerce_review_order_before_payment', array( $this, 'climate_notice' ), 5 );
		add_action( 'woocommerce_checkout_create_order', array( $this, 'stamp_order' ) );
		add_action( 'woocommerce_admin_order_data_after_shipping_address', array( $this, 'admin_panel' ) );
	}

	/** @return list<array{name:string,restricted:list<string>}> */
	private function cart_items(): array {
		$items = array();
		foreach ( WC()->cart ? WC()->cart->get_cart() : array() as $line ) {
			$p = $line['data'];
			if ( $p instanceof \WC_Product ) {
				$items[] = array(
					'name'       => $p->get_name(),
					'restricted' => CareAdmin::restricted_states( $p ),
				);
			}
		}
		return $items;
	}

	private function destination_state(): string {
		$customer = WC()->customer;
		return $customer ? strtoupper( (string) ( $customer->get_shipping_state() ? $customer->get_shipping_state() : $customer->get_billing_state() ) ) : '';
	}

	/**
	 * @param array<string,mixed> $data
	 */
	public function validate( array $data, \WP_Error $errors ): void {
		$state   = strtoupper( (string) ( ! empty( $data['ship_to_different_address'] ) ? $data['shipping_state'] : $data['billing_state'] ) );
		$blocked = StateRestrictions::blocked( $this->cart_items(), $state );
		if ( $blocked ) {
			$errors->add( 'rb_restricted', esc_html( StateRestrictions::message( $blocked, $state ) ) );
		}

		$climate = ( new ClimateGuard() )->assess( $state ? $state : 'MI', (int) wp_date( 'n' ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce verified the checkout nonce.
		if ( $climate['hold'] && WC()->cart->needs_shipping() && empty( $_POST['rb_winter_ok'] ) ) {
			$errors->add( 'rb_winter', esc_html__( 'It\'s deep winter at your address. Tick "Ship now with a heat pack" or choose local pickup — otherwise we\'ll hold your order until a mild week.', 'rootbound-core' ) );
		}
	}

	public function cart_notice(): void {
		$state   = $this->destination_state();
		$blocked = StateRestrictions::blocked( $this->cart_items(), $state );
		if ( $blocked && ! is_checkout() ) {
			wc_add_notice( esc_html( StateRestrictions::message( $blocked, $state ) ), 'error' );
		}
	}

	public function climate_notice(): void {
		$state = $this->destination_state();
		if ( '' === $state || ! WC()->cart->needs_shipping() ) {
			return;
		}
		$c = ( new ClimateGuard() )->assess( $state, (int) wp_date( 'n' ) );
		if ( ! $c['protection'] ) {
			return;
		}
		echo '<div class="rb-climate rb-climate--' . esc_attr( (string) $c['protection'] ) . '"><strong>' .
			esc_html( 'heat_pack' === $c['protection'] ? __( 'Cold-weather packing included', 'rootbound-core' ) : __( 'Heat protection included', 'rootbound-core' ) ) .
			'</strong> ' . esc_html( $c['note'] ) . '</div>';
		if ( $c['hold'] ) {
			echo '<p class="form-row"><label class="checkbox"><input type="checkbox" name="rb_winter_ok" value="1"> ' .
				esc_html__( 'Ship now with a heat pack — I understand plants may still stress in extreme cold.', 'rootbound-core' ) . '</label></p>';
		}
	}

	/** Copy the chosen rate's logistics data onto the order for the packing team. */
	public function stamp_order( \WC_Order $order ): void {
		foreach ( $order->get_shipping_methods() as $item ) {
			if ( 'rootbound_live_plants' !== $item->get_method_id() ) {
				continue;
			}
			$order->update_meta_data( '_rb_ship_date', (string) $item->get_meta( 'ship_date' ) );
			$order->update_meta_data( '_rb_protection', (string) $item->get_meta( 'protection' ) );
			$order->update_meta_data( '_rb_boxes', (string) $item->get_meta( 'boxes' ) );
			$order->update_meta_data( '_rb_priority', (string) $item->get_meta( 'priority' ) );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$order->update_meta_data( '_rb_winter_ok', empty( $_POST['rb_winter_ok'] ) ? 'no' : 'yes' );
	}

	public function admin_panel( \WC_Order $order ): void {
		$ship = $order->get_meta( '_rb_ship_date' );
		if ( ! $ship ) {
			return;
		}
		$boxes = json_decode( (string) $order->get_meta( '_rb_boxes' ), true );
		$boxes = is_array( $boxes ) ? $boxes : array();
		echo '<div class="rb-admin-logistics"><h3>' . esc_html__( 'Greenhouse', 'rootbound-core' ) . '</h3><p>';
		echo '<strong>' . esc_html__( 'Ship on:', 'rootbound-core' ) . '</strong> ' . esc_html( $ship ) . '<br>';
		echo '<strong>' . esc_html__( 'Boxes:', 'rootbound-core' ) . '</strong> ' . esc_html( implode( ', ', array_map( static fn( $t, $n ) => "{$n} × {$t}", array_keys( $boxes ), $boxes ) ) ) . '<br>';
		echo '<strong>' . esc_html__( 'Protection:', 'rootbound-core' ) . '</strong> ' . esc_html( $order->get_meta( '_rb_protection' ) ? $order->get_meta( '_rb_protection' ) : 'none' );
		if ( 'yes' === $order->get_meta( '_rb_priority' ) ) {
			echo '<br><strong>' . esc_html__( 'PRIORITY SERVICE', 'rootbound-core' ) . '</strong>';
		}
		echo '</p></div>';
	}
}
