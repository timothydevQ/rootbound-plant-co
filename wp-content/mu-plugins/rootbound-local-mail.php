<?php
/**
 * Plugin Name: Rootbound local mail sender
 * Description: On local installs, send mail from a valid address. WordPress defaults to
 *              wordpress@<host>, and PHPMailer rejects "wordpress@localhost" as invalid, so every
 *              email (orders, contact form, newsletter alerts) would fail before reaching Mailpit.
 *
 * @package RootboundCore
 */

defined( 'ABSPATH' ) || exit;

if ( 'local' === wp_get_environment_type() ) {
	add_filter(
		'wp_mail_from',
		static fn( string $from ): string => str_ends_with( $from, '@localhost' ) ? 'shop@rootbound.local' : $from
	);
}
