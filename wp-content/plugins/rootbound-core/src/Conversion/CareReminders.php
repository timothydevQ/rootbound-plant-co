<?php
/**
 * Post-purchase journey: an opt-in "how's your plant doing?" email with personalised care
 * tips N days after the order completes. Happy plants → fewer refunds → repeat customers.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Conversion;

use Rootbound\Core\Catalog\CareAdmin;
use Rootbound\Core\Support\Settings;

defined( 'ABSPATH' ) || exit;

final class CareReminders {

	public const HOOK = 'rootbound_care_reminder';

	public function __construct( private Settings $settings ) {}

	public function register(): void {
		add_action( 'woocommerce_review_order_before_submit', array( $this, 'optin' ), 5 );
		add_action( 'woocommerce_checkout_create_order', array( $this, 'save_optin' ) );
		add_action( 'woocommerce_order_status_completed', array( $this, 'schedule' ) );
		add_action( self::HOOK, array( $this, 'send' ) );
	}

	public function optin(): void {
		// Unticked by default: consent must be given, not assumed.
		woocommerce_form_field(
			'rb_care_optin',
			array(
				'type'  => 'checkbox',
				'class' => array( 'form-row-wide' ),
				'label' => __( 'Email me care tips for my new plants (one email, ~10 days after delivery)', 'rootbound-core' ),
			)
		);
	}

	public function save_optin( \WC_Order $order ): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$order->update_meta_data( '_rb_care_optin', empty( $_POST['rb_care_optin'] ) ? 'no' : 'yes' );
	}

	public function schedule( int $order_id ): void {
		$order = wc_get_order( $order_id );
		if ( ! $order || 'yes' !== $order->get_meta( '_rb_care_optin' ) || $order->get_meta( '_rb_care_scheduled' ) || ! function_exists( 'as_schedule_single_action' ) ) {
			return;
		}
		$days = max( 1, (int) $this->settings->get( 'care_reminder_days' ) );
		as_schedule_single_action( time() + $days * DAY_IN_SECONDS, self::HOOK, array( 'order_id' => $order_id ), 'rootbound' );
		$order->update_meta_data( '_rb_care_scheduled', time() );
		$order->save();
	}

	public function send( int $order_id ): void {
		$order = wc_get_order( $order_id );
		if ( ! $order || in_array( $order->get_status(), array( 'refunded', 'cancelled' ), true ) ) {
			return;
		}
		$rows = '';
		foreach ( $order->get_items() as $item ) {
			/** @var \WC_Order_Item_Product $item */
			$product = $item->get_product();
			$profile = $product ? CareAdmin::profile( $product ) : null;
			if ( ! $profile ) {
				continue;
			}
			$rows .= '<h3 style="margin:16px 0 4px">' . esc_html( $product->get_name() ) . '</h3><ul style="margin:0;padding-left:18px">'
				. '<li><strong>' . esc_html__( 'Light:', 'rootbound-core' ) . '</strong> ' . esc_html( $profile->light_label() ) . '</li>'
				. '<li><strong>' . esc_html__( 'Water:', 'rootbound-core' ) . '</strong> ' . esc_html( $profile->water_label() ) . '</li>'
				. ( 'high' === $profile->humidity ? '<li><strong>' . esc_html__( 'Humidity:', 'rootbound-core' ) . '</strong> ' . esc_html__( 'Prefers humid air. Group it with other plants or mist it in winter.', 'rootbound-core' ) . '</li>' : '' )
				. '</ul>';
		}
		if ( '' === $rows ) {
			return;
		}
		$mailer  = WC()->mailer();
		$subject = __( 'How are your new plants settling in?', 'rootbound-core' );
		$body    = '<p>' . esc_html( sprintf( /* translators: %s: first name */ __( 'Hi %s — a week or so in is when new plants adjust to your home. A few drooping leaves are normal. Here\'s what yours want:', 'rootbound-core' ), $order->get_billing_first_name() ) ) . '</p>'
			. $rows
			. '<p>' . esc_html__( 'Something looks off? Just reply to this email with a photo — a real person on our greenhouse team will help.', 'rootbound-core' ) . '</p>';
		$mailer->send( $order->get_billing_email(), $subject, $mailer->wrap_message( $subject, $body ), array( 'Content-Type: text/html; charset=UTF-8' ) );
		$order->add_order_note( 'Care-tips email sent.' );
	}
}
