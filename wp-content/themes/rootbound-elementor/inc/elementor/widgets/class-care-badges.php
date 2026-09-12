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

	public function get_categories(): array {
		return array( 'rootbound' );
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'content', array( 'label' => __( 'Display', 'rootbound-elementor' ) ) );
		$this->add_control( 'show_facts', array( 'label' => __( 'Show light & water facts', 'rootbound-elementor' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ) );
		$this->end_controls_section();
	}
