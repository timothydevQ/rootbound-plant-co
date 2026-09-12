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
