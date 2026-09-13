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
