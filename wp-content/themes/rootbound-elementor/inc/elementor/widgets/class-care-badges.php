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
		$this->add_control(
			'show_facts',
			array(
				'label'   => __( 'Show light & water facts', 'rootbound-elementor' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);
		$this->end_controls_section();
	}

	protected function render(): void {
		global $product;
		$care = function_exists( 'rootbound_care' ) ? rootbound_care( $product instanceof \WC_Product ? $product : null ) : null;
		if ( ! $care ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<ul class="rb-badges"><li class="rb-badge rb-badge--pet-safe">' . esc_html__( 'Pet-safe', 'rootbound-elementor' ) . '</li><li class="rb-badge rb-badge--easy">' . esc_html__( 'Easy care', 'rootbound-elementor' ) . '</li></ul>';
			}
			return;
		}
		get_template_part( 'template-parts/badges', null, array( 'care' => $care ) );
		if ( 'yes' === $this->get_settings_for_display()['show_facts'] ) {
			echo '<ul class="rb-quickfacts"><li><strong>' . esc_html__( 'Light:', 'rootbound-elementor' ) . '</strong> ' . esc_html( $care->light_label() ) . '</li><li><strong>' . esc_html__( 'Water:', 'rootbound-elementor' ) . '</strong> ' . esc_html( $care->water_label() ) . '</li></ul>';
		}
	}
}
