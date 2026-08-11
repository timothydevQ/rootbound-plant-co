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
