<?php
/**
 * "This is a gift" at checkout: gift note (printed on a card in the box) and a gift receipt
 * (no prices on the packing slip). Plants are a top gifting category — this is table stakes.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Checkout;

defined( 'ABSPATH' ) || exit;

final class GiftOptions {

	private const MAX = 200;

	public function register(): void {
		add_action( 'woocommerce_after_order_notes', array( $this, 'fields' ) );
		add_action( 'woocommerce_after_checkout_validation', array( $this, 'validate' ), 30, 2 );
		add_action( 'woocommerce_checkout_create_order', array( $this, 'save' ) );
		add_action( 'woocommerce_admin_order_data_after_billing_address', array( $this, 'admin' ) );
		add_action( 'woocommerce_email_after_order_table', array( $this, 'email' ), 10, 3 );
	}

	public function fields( \WC_Checkout $checkout ): void {
		echo '<div class="rb-gift"><h3>' . esc_html__( 'Gift options', 'rootbound-core' ) . '</h3>';
		woocommerce_form_field(
			'rb_is_gift',
			array(
				'type'  => 'checkbox',
				'label' => __( 'This order is a gift (include a note and hide prices on the packing slip)', 'rootbound-core' ),
				'class' => array( 'form-row-wide' ),
			),
			$checkout->get_value( 'rb_is_gift' )
		);
		woocommerce_form_field(
			'rb_gift_note',
			array(
				'type'              => 'textarea',
				'label'             => __( 'Gift note', 'rootbound-core' ),
				'placeholder'       => __( 'Add a short message for the recipient', 'rootbound-core' ),
				'class'             => array( 'form-row-wide', 'rb-gift__note' ),
				'custom_attributes' => array( 'maxlength' => self::MAX ),
			),
			$checkout->get_value( 'rb_gift_note' )
		);
		echo '</div>';
	}

	/** @param array<string,mixed> $data */
	public function validate( array $data, \WP_Error $errors ): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$note = sanitize_textarea_field( wp_unslash( $_POST['rb_gift_note'] ?? '' ) );
		if ( mb_strlen( $note ) > self::MAX ) {
			/* translators: %d: max characters */
			$errors->add( 'rb_gift_note', esc_html( sprintf( __( 'Gift notes are limited to %d characters so they fit on the card.', 'rootbound-core' ), self::MAX ) ) );
		}
	}

	public function save( \WC_Order $order ): void {
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		if ( empty( $_POST['rb_is_gift'] ) ) {
			return;
		}
		$order->update_meta_data( '_rb_is_gift', 'yes' );
		$order->update_meta_data( '_rb_gift_note', mb_substr( sanitize_textarea_field( wp_unslash( $_POST['rb_gift_note'] ?? '' ) ), 0, self::MAX ) );
		// phpcs:enable
	}

	public function admin( \WC_Order $order ): void {
		if ( 'yes' !== $order->get_meta( '_rb_is_gift' ) ) {
			return;
		}
		echo '<p class="rb-admin-gift"><strong>' . esc_html__( 'Gift order — no prices on packing slip', 'rootbound-core' ) . '</strong>';
		$note = (string) $order->get_meta( '_rb_gift_note' );
		if ( $note ) {
			echo '<br>' . esc_html__( 'Card:', 'rootbound-core' ) . ' “' . esc_html( $note ) . '”';
		}
		echo '</p>';
	}

	/** @param \WC_Order $order */
	public function email( $order, bool $sent_to_admin, bool $plain ): void {
		if ( ! $order instanceof \WC_Order || 'yes' !== $order->get_meta( '_rb_is_gift' ) ) {
			return;
		}
		$text = __( 'Gift note on the card:', 'rootbound-core' ) . ' ' . (string) $order->get_meta( '_rb_gift_note' );
		echo $plain ? esc_html( $text ) . "\n" : '<p>' . esc_html( $text ) . '</p>';
	}
}
