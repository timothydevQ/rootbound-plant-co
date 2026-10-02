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
		$this->id                   = 'rootbound_live_plants';
		$this->instance_id          = absint( $instance_id );
		$this->method_title         = __( 'Live plant delivery', 'rootbound-core' );
		$this->method_description   = __( 'Box packing by pot size, distance zones, seasonal heat/cool packs and safe ship windows.', 'rootbound-core' );
		$this->supports             = array( 'shipping-zones', 'instance-settings', 'instance-settings-modal' );
		$this->instance_form_fields = array(
			'title'          => array(
				'title'   => __( 'Title', 'rootbound-core' ),
				'type'    => 'text',
				'default' => __( 'Live plant delivery', 'rootbound-core' ),
			),
			'free_threshold' => array(
				'title'       => __( 'Free shipping over ($)', 'rootbound-core' ),
				'type'        => 'price',
				'default'     => '99',
				'description' => __( 'Protection packs are still included free. 0 disables.', 'rootbound-core' ),
			),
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
			$plants[] = array(
				'pot_inches' => $profile ? $profile->pot_inches : 4,
				'qty'        => (int) $line['quantity'],
			);
		}
		if ( ! $plants ) {
			return;
		}

		$settings      = new Settings();
		$boxing        = new PlantBoxing();
		$boxes         = $boxing->boxes( $plants );
		$zone          = (int) apply_filters( 'rootbound_zone', ZoneDistance::zone( (string) $settings->get( 'origin_state' ), $state ), $state );
		$climate       = ( new ClimateGuard() )->assess( $state, (int) wp_date( 'n' ) );
		[ $min, $max ] = ZoneDistance::transit_days( $zone );
		$window        = $settings->ship_window()->delivery_window( $settings->now(), $min, $max );

		$cost      = $boxing->price( $boxes, $zone, $climate['fee_per_box'] );
		$threshold = (float) $this->get_option( 'free_threshold', 99 );
		$subtotal  = (float) ( $package['contents_cost'] ?? 0 );
		$free      = $threshold > 0 && $subtotal >= $threshold;

		$label = sprintf(
			/* translators: 1: method title 2: ship date 3: arrival from 4: arrival to */
			__( '%1$s — ships %2$s, arrives %3$s–%4$s', 'rootbound-core' ),
			$free ? __( 'Free plant delivery', 'rootbound-core' ) : $this->title,
			wp_date( 'D M j', $window['ship']->getTimestamp() ),
			wp_date( 'M j', $window['from']->getTimestamp() ),
			wp_date( 'M j', $window['to']->getTimestamp() )
		);

		$this->add_rate(
			array(
				'id'        => $this->get_rate_id(),
				'label'     => $label,
				'cost'      => $free ? 0 : $cost,
				'package'   => $package,
				'meta_data' => array(
					'boxes'        => wp_json_encode( $boxes ),
					'zone'         => $zone,
					'priority'     => ZoneDistance::is_priority( $zone ) ? 'yes' : 'no',
					'protection'   => (string) $climate['protection'],
					'ship_date'    => $window['ship']->format( 'Y-m-d' ),
					'climate_hold' => $climate['hold'] ? 'yes' : 'no',
				),
			)
		);
	}
}
