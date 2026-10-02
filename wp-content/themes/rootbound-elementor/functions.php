<?php
/**
 * Rootbound Elementor child theme.
 *
 * @package RootboundElementor
 */

defined( 'ABSPATH' ) || exit;

define( 'ROOTBOUND_THEME_DIR', get_stylesheet_directory() );
define( 'ROOTBOUND_THEME_URI', get_stylesheet_directory_uri() );

require_once ROOTBOUND_THEME_DIR . '/inc/setup.php';
require_once ROOTBOUND_THEME_DIR . '/inc/template-tags.php';
require_once ROOTBOUND_THEME_DIR . '/inc/assets.php';
require_once ROOTBOUND_THEME_DIR . '/inc/woocommerce.php';
require_once ROOTBOUND_THEME_DIR . '/inc/newsletter.php';
require_once ROOTBOUND_THEME_DIR . '/inc/contact.php';
require_once ROOTBOUND_THEME_DIR . '/inc/elementor/loader.php';
