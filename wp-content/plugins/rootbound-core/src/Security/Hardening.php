<?php
/**
 * WordPress hardening: security headers, XML-RPC off, user enumeration blocked,
 * login rate limiting (token bucket per IP and per username).
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Security;

defined( 'ABSPATH' ) || exit;

final class Hardening {

	public function register(): void {
		add_action( 'template_redirect', array( $this, 'headers' ), 0 );
		add_filter( 'xmlrpc_enabled', '__return_false' );
		add_filter( 'wp_headers', static function ( array $h ): array {
			unset( $h['X-Pingback'] );
			return $h;
		} );
		remove_action( 'wp_head', 'wp_generator' );
		add_filter( 'rest_endpoints', array( $this, 'hide_users' ) );
		add_action( 'template_redirect', array( $this, 'block_author_scan' ), 1 );
		add_filter( 'authenticate', array( $this, 'throttle_login' ), 25, 3 );
		add_filter( 'login_errors', static fn() => esc_html__( 'Incorrect username or password.', 'rootbound-core' ) );
	}

	public function headers(): void {
		if ( headers_sent() ) {
			return;
		}
		header( 'X-Content-Type-Options: nosniff' );
		header( 'X-Frame-Options: SAMEORIGIN' );
		header( 'Referrer-Policy: strict-origin-when-cross-origin' );
		header( 'Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(self "https://js.stripe.com")' );
		if ( is_ssl() ) {
			header( 'Strict-Transport-Security: max-age=31536000; includeSubDomains' );
		}
		header(
			'Content-Security-Policy-Report-Only: ' . implode(
				'; ',
				array(
					"default-src 'self'",
					"script-src 'self' 'unsafe-inline' https://js.stripe.com https://www.paypal.com https://www.googletagmanager.com https://challenges.cloudflare.com",
					"style-src 'self' 'unsafe-inline'",
					"img-src 'self' data: https:",
					"connect-src 'self' https://api.stripe.com https://www.paypal.com https://*.google-analytics.com https://challenges.cloudflare.com",
					"frame-src https://js.stripe.com https://hooks.stripe.com https://www.paypal.com https://challenges.cloudflare.com",
					"frame-ancestors 'self'",
					"object-src 'none'",
					"base-uri 'self'",
				)
			)
		);
		if ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() ) ) {
			header( 'Cache-Control: no-store, private' );
		}
	}

	/** @param array<string,mixed> $endpoints */
	public function hide_users( array $endpoints ): array {
		if ( ! current_user_can( 'list_users' ) ) {
			unset( $endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
		}
		return $endpoints;
	}
