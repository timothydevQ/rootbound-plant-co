<?php
/**
 * Hello Elementor renders template-parts/dynamic-header.php (instead of header.php) while its
 * header/footer experiment is active. Use the theme's own header in both cases.
 *
 * @package RootboundElementor
 */

defined( 'ABSPATH' ) || exit;

get_template_part( 'template-parts/header' );
