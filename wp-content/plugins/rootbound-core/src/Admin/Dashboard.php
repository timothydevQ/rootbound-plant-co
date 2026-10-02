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

	public function render(): void {
		$to_pack = wc_get_orders(
			array(
				'status' => array( 'processing' ),
				'limit'  => -1,
				'return' => 'ids',
			)
		);
		$by_day  = array();
		foreach ( $to_pack as $id ) {
			$day            = (string) wc_get_order( $id )?->get_meta( '_rb_ship_date' );
			$day            = '' !== $day ? $day : 'unscheduled';
			$by_day[ $day ] = ( $by_day[ $day ] ?? 0 ) + 1;
		}
		ksort( $by_day );

		echo '<h3>' . esc_html__( 'Orders to pack, by ship day', 'rootbound-core' ) . '</h3><ul>';
		foreach ( array_slice( $by_day, 0, 5, true ) as $day => $n ) {
			echo '<li><strong>' . esc_html( $day ) . '</strong> — ' . esc_html( (string) $n ) . '</li>';
		}
		echo $by_day ? '' : '<li>' . esc_html__( 'No orders waiting', 'rootbound-core' ) . '</li>';
		echo '</ul>';

		echo '<h3>' . esc_html__( 'Gift card liability', 'rootbound-core' ) . '</h3><p>' . wp_kses_post( wc_price( $this->ledger->liability() ) ) . ' <span class="description">' . esc_html__( 'unspent balances', 'rootbound-core' ) . '</span></p>';

		echo '<h3>' . esc_html__( 'Most-wanted restocks', 'rootbound-core' ) . '</h3><ul>';
		foreach ( BackInStock::demand( 5 ) as $row ) {
			$p = wc_get_product( $row['product_id'] );
			if ( $p ) {
				echo '<li>' . esc_html( $p->get_name() ) . ' — ' . esc_html( sprintf( /* translators: %d: count */ _n( '%d waiting', '%d waiting', $row['waiting'], 'rootbound-core' ), $row['waiting'] ) ) . '</li>';
			}
		}
		echo '</ul>';
	}
}
