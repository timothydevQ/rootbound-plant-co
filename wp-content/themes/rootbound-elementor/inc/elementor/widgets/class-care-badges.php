<?php
/**
 * Elementor widget: Care badges + quick care facts for the current product (Theme Builder single-product templates).
 *
 * @package RootboundElementor
 */

namespace Rootbound\Elementor;

use Elementor\Controls_Manager;
use Elementor\Widget_Base;

defined( 'ABSPATH' ) || exit;

class Care_Badges extends Widget_Base {

	public function get_name(): string {
		return 'rootbound-care-badges';
	}

	public function get_title(): string {
		return __( 'Plant Care Badges', 'rootbound-elementor' );
	}

	public function get_icon(): string {
		return 'eicon-product-info';
	}
