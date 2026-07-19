<?php
/**
 * "Live plant delivery" shipping method.
 *
 * Rate = boxes (from pot sizes) × zone price (origin→destination distance) + seasonal
 * protection per box (heat pack / insulated liner). The rate label tells the customer
 * when the order ships and when it should arrive — the #1 question for live plants.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Shipping;

use Rootbound\Core\Catalog\CareAdmin;
use Rootbound\Core\Support\Settings;

defined( 'ABSPATH' ) || exit;

class LivePlantsMethod extends \WC_Shipping_Method {

	/** @param int $instance_id */
	public function __construct( $instance_id = 0 ) {
		$this->id                 = 'rootbound_live_plants';
		$this->instance_id        = absint( $instance_id );
		$this->method_title       = __( 'Live plant delivery', 'rootbound-core' );
		$this->method_description = __( 'Box packing by pot size, distance zones, seasonal heat/cool packs and safe ship windows.', 'rootbound-core' );
		$this->supports           = array( 'shipping-zones', 'instance-settings', 'instance-settings-modal' );
		$this->instance_form_fields = array(
			'title'          => array( 'title' => __( 'Title', 'rootbound-core' ), 'type' => 'text', 'default' => __( 'Live plant delivery', 'rootbound-core' ) ),
			'free_threshold' => array( 'title' => __( 'Free shipping over ($)', 'rootbound-core' ), 'type' => 'price', 'default' => '99', 'description' => __( 'Protection packs are still included free. 0 disables.', 'rootbound-core' ) ),
		);
		$this->init_settings();
		$this->title   = (string) $this->get_option( 'title' );
		$this->enabled = 'yes';
		add_action( 'woocommerce_update_options_shipping_' . $this->id, array( $this, 'process_admin_options' ) );
	}

	/** @param array<string,mixed> $package */
	public function calculate_shipping( $package = array() ): void {
		$state = strtoupper( (string) ( $package['destination']['state'] ?? '' ) );
		if ( 'US' !== ( $package['destination']['country'] ?? '' ) || '' === $state ) {
			return;
		}

		$plants = array();
		foreach ( (array) $package['contents'] as $line ) {
			$product = $line['data'] ?? null;
			if ( ! $product instanceof \WC_Product || ! $product->needs_shipping() ) {
				continue;
			}
			$profile  = CareAdmin::profile( $product );
			$plants[] = array( 'pot_inches' => $profile ? $profile->pot_inches : 4, 'qty' => (int) $line['quantity'] );
		}
		if ( ! $plants ) {
			return;
		}
