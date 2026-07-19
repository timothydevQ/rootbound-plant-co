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
