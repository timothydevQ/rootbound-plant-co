<?php
/**
 * Footer newsletter sign-up.
 *
 * Stores addresses in the `rootbound_newsletter_subscribers` option (email => ISO timestamp) and
 * notifies the site admin, so the form works without a third-party service. Swap the storage
 * for an ESP API call (Klaviyo, Mailchimp…) when one is chosen.
 *
 * No nonce: the form is rendered into full-page-cached HTML, where a nonce would go stale and
 * reject real sign-ups. Subscribing is low-risk and idempotent; a honeypot field filters bots.
 *
 * @package RootboundElementor
 */

defined( 'ABSPATH' ) || exit;

/**
 * Handles the sign-up POST and redirects back with ?newsletter=ok|invalid.
 */
function rootbound_newsletter_submit(): void {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- see file docblock.
	$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	$bot   = ! empty( $_POST['rootbound_hp'] );
	// phpcs:enable

	$back = wp_get_referer() ? wp_get_referer() : home_url( '/' );
	$back = remove_query_arg( 'newsletter', $back );

	if ( $bot ) {
		wp_safe_redirect( add_query_arg( 'newsletter', 'ok', $back ) . '#rb-newsletter-title' );
		exit;
	}
	if ( ! is_email( $email ) ) {
		wp_safe_redirect( add_query_arg( 'newsletter', 'invalid', $back ) . '#rb-newsletter-title' );
		exit;
	}

	$subscribers = (array) get_option( 'rootbound_newsletter_subscribers', array() );
	if ( ! isset( $subscribers[ $email ] ) ) {
		$subscribers[ $email ] = gmdate( 'c' );
		update_option( 'rootbound_newsletter_subscribers', $subscribers, false );
		wp_mail(
			get_option( 'admin_email' ),
			/* translators: %s: email address */
			sprintf( __( 'New newsletter subscriber: %s', 'rootbound-elementor' ), $email ),
			/* translators: %d: subscriber count */
			sprintf( __( 'Total subscribers: %d', 'rootbound-elementor' ), count( $subscribers ) )
		);
	}

	wp_safe_redirect( add_query_arg( 'newsletter', 'ok', $back ) . '#rb-newsletter-title' );
	exit;
}
add_action( 'admin_post_nopriv_rootbound_newsletter', 'rootbound_newsletter_submit' );
add_action( 'admin_post_rootbound_newsletter', 'rootbound_newsletter_submit' );
