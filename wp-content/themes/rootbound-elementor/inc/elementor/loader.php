<?php
/**
 * Elementor: "Rootbound" widget category, widgets, and performance defaults.
 *
 * @package RootboundElementor
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'elementor/elements/categories_registered',
	static fn( $m ) => $m->add_category( 'rootbound', array( 'title' => __( 'Rootbound', 'rootbound-elementor' ), 'icon' => 'eicon-leaf' ) )
);
