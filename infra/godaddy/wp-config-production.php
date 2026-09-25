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

define( 'WP_MEMORY_LIMIT', '256M' );
define( 'WP_POST_REVISIONS', 10 );
// cPanel → Cron Jobs: */5 * * * *  cd ~/public_html && /usr/local/bin/wp cron event run --due-now >/dev/null 2>&1
// Action Scheduler runs restock emails, care reminders and Cloudflare purges — it needs reliable cron.
define( 'DISABLE_WP_CRON', true );

// Secrets — generate with: php -r "echo bin2hex(random_bytes(32));"
define( 'ROOTBOUND_GIFTCARD_PEPPER', '' );  // NEVER change after launch: existing gift card codes stop matching
define( 'ROOTBOUND_CF_ZONE_ID', '' );       // terraform output zone_id
define( 'ROOTBOUND_CF_API_TOKEN', '' );     // token scoped to Zone → Cache Purge only
define( 'ROOTBOUND_TURNSTILE_SITE_KEY', '' );
define( 'ROOTBOUND_TURNSTILE_SECRET', '' );
