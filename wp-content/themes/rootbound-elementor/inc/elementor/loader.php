<?php
/**
 * Elementor: "Rootbound" widget category, widgets, and performance defaults.
 *
 * @package RootboundElementor
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'elementor/elements/categories_registered',
	static fn( $m ) => $m->add_category(
		'rootbound',
		array(
			'title' => __( 'Rootbound', 'rootbound-elementor' ),
			'icon'  => 'eicon-leaf',
		)
	)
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

add_action(
	'after_switch_theme',
	static function (): void {
		update_option( 'elementor_css_print_method', 'external' );
		update_option( 'elementor_experiment-e_optimized_markup', 'active' );
		update_option( 'elementor_experiment-e_font_icon_svg', 'active' );
		update_option( 'elementor_disable_color_schemes', 'yes' );
		update_option( 'elementor_disable_typography_schemes', 'yes' );
		update_option( 'elementor_google_font', '0' );
	}
);
