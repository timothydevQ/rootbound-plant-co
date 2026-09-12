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

add_action(
	'elementor/widgets/register',
	static function ( $widgets ): void {
		require_once __DIR__ . '/widgets/class-plant-finder.php';
		require_once __DIR__ . '/widgets/class-care-badges.php';
		require_once __DIR__ . '/widgets/class-ship-window.php';
		$widgets->register( new \Rootbound\Elementor\Plant_Finder() );
		$widgets->register( new \Rootbound\Elementor\Care_Badges() );
		$widgets->register( new \Rootbound\Elementor\Ship_Window() );
	}
);
