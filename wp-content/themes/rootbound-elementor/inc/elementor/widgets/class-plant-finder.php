<?php
/**
 * Elementor widget: Plant Finder quiz (wraps the plugin's [rootbound_plant_finder] shortcode).
 *
 * @package RootboundElementor
 */

namespace Rootbound\Elementor;

use Elementor\Controls_Manager;
use Elementor\Widget_Base;

defined( 'ABSPATH' ) || exit;

class Plant_Finder extends Widget_Base {

	public function get_name(): string {
		return 'rootbound-plant-finder';
	}

	public function get_title(): string {
		return __( 'Plant Finder Quiz', 'rootbound-elementor' );
	}

	public function get_icon(): string {
		return 'eicon-form-horizontal';
	}

	public function get_categories(): array {
		return array( 'rootbound' );
	}

	public function get_keywords(): array {
		return array( 'quiz', 'plant', 'finder', 'recommend' );
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'content', array( 'label' => __( 'Content', 'rootbound-elementor' ) ) );
		$this->add_control(
			'heading',
			array(
				'label'   => __( 'Heading', 'rootbound-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Find the right plant for your space', 'rootbound-elementor' ),
			)
		);
		$this->add_control(
			'intro',
			array(
				'label'   => __( 'Intro', 'rootbound-elementor' ),
				'type'    => Controls_Manager::TEXTAREA,
				'default' => __( 'Answer three quick questions and we\'ll recommend plants suited to your light, schedule and household.', 'rootbound-elementor' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'style',
			array(
				'label' => __( 'Chips', 'rootbound-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'chip_active',
			array(
				'label'     => __( 'Selected colour', 'rootbound-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .rb-chip:has(input:checked)' => 'border-color: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();
	}

	protected function render(): void {
		$s = $this->get_settings_for_display();
		echo '<div class="rb-finder-widget">';
		if ( $s['heading'] ) {
			echo '<h2 class="rb-finder-widget__title">' . esc_html( $s['heading'] ) . '</h2>';
		}
		if ( $s['intro'] ) {
			echo '<p>' . esc_html( $s['intro'] ) . '</p>';
		}
		echo do_shortcode( '[rootbound_plant_finder]' );
		echo '</div>';
	}
}
