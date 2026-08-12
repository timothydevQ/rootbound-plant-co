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
		woocommerce_form_field( 'rb_care_optin', array( 'type' => 'checkbox', 'class' => array( 'form-row-wide' ), 'label' => __( 'Email me care tips for my new plants (one email, ~10 days after delivery)', 'rootbound-core' ) ) );
	}

	public function save_optin( \WC_Order $order ): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$order->update_meta_data( '_rb_care_optin', empty( $_POST['rb_care_optin'] ) ? 'no' : 'yes' );
	}
