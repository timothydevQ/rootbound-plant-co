<?php
/**
 * Add to wp-config.php on GoDaddy (above "That's all, stop editing!").
 * DB credentials stay in the cPanel-generated part of the file.
 *
 * @package Rootbound
 */

define( 'WP_ENVIRONMENT_TYPE', 'production' ); // 'staging' on the staging copy

define( 'DISALLOW_FILE_EDIT', true );
define( 'DISALLOW_FILE_MODS', true );   // plugins/themes only change through Composer + deploy.sh
define( 'FORCE_SSL_ADMIN', true );
define( 'WP_DEBUG', false );
define( 'WP_DEBUG_DISPLAY', false );

// Cloudflare terminates TLS; trust its scheme header so is_ssl() is right (no redirect loops).
if ( ( $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '' ) === 'https' ) {
	$_SERVER['HTTPS'] = 'on';
}
// Only after the .htaccess origin lockdown is active — otherwise CF-Connecting-IP can be spoofed.
// define( 'ROOTBOUND_BEHIND_CLOUDFLARE', true );
