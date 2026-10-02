<?php
/**
 * Elementor widget: live ship-window countdown card for landing pages and product templates.
 * Renders a cache-safe placeholder; theme JS fills it from /wp-json/rootbound/v1/ship-window.
 *
 * @package RootboundElementor
 */

namespace Rootbound\Elementor;

use Elementor\Controls_Manager;
use Elementor\Widget_Base;

defined( 'ABSPATH' ) || exit;

class Ship_Window extends Widget_Base {

	public function get_name(): string {
		return 'rootbound-ship-window';
	}

	public function get_title(): string {
		return __( 'Ship Window Countdown', 'rootbound-elementor' );
	}

	public function get_icon(): string {
		return 'eicon-countdown';
	}

	public function get_categories(): array {
		return array( 'rootbound' );
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'content', array( 'label' => __( 'Content', 'rootbound-elementor' ) ) );
		$this->add_control(
			'fallback',
			array(
				'label'   => __( 'Fallback text', 'rootbound-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Order by noon Mon–Wed to ship same day.', 'rootbound-elementor' ),
			)
		);
		$this->end_controls_section();
		$this->start_controls_section(
			'style',
			array(
				'label' => __( 'Card', 'rootbound-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'bg',
			array(
				'label'     => __( 'Background', 'rootbound-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .rb-shipcard' => 'background: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();
	}

	protected function render(): void {
		$s = $this->get_settings_for_display();
		echo '<div class="rb-shipcard" data-rb-shipbar><span data-rb-shipbar-text>' . esc_html( $s['fallback'] ) . '</span><span class="rb-shipcard__climate" data-rb-shipbar-climate></span></div>';
	}
}
