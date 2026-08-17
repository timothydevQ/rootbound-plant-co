<?php
/**
 * wp-admin dashboard widget: what ships next, gift-card liability, and which sold-out plants
 * customers are waiting for (restock demand = purchasing signal).
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Admin;

use Rootbound\Core\Conversion\BackInStock;
use Rootbound\Core\Giftcards\Ledger;

defined( 'ABSPATH' ) || exit;

final class Dashboard {

	public function __construct( private Ledger $ledger ) {}

	public function register(): void {
		add_action( 'wp_dashboard_setup', array( $this, 'widget' ) );
	}

	public function widget(): void {
		if ( current_user_can( 'manage_woocommerce' ) ) {
			wp_add_dashboard_widget( 'rootbound_greenhouse', __( 'Greenhouse at a glance', 'rootbound-core' ), array( $this, 'render' ) );
		}
	}
