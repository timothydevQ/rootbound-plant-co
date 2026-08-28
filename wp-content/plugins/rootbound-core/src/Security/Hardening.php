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

	public function block_author_scan(): void {
		if ( isset( $_GET['author'] ) && ! is_admin() ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	}

	/**
	 * Two buckets: per IP (credential stuffing across usernames) and per username (targeted guessing
	 * from rotating IPs). Either running dry blocks the attempt before the password is checked.
	 *
	 * @param \WP_User|\WP_Error|null $user
	 */
	public function throttle_login( $user, string $username = '', string $password = '' ) {
		if ( '' === $username ) {
			return $user;
		}
		$store = new TransientStore();
		$by_ip = new RateLimiter( $store, 10, 1 / 60 ); // 10 burst, then 1/min
		$by_un = new RateLimiter( $store, 5, 1 / 180 ); // 5 burst, then 1 per 3 min
		if ( ! $by_ip->attempt( 'login-ip|' . self::client_ip() ) || ! $by_un->attempt( 'login-user|' . strtolower( $username ) ) ) {
			return new \WP_Error( 'rb_throttled', esc_html__( 'Too many login attempts. Please wait a few minutes or reset your password.', 'rootbound-core' ) );
		}
		return $user;
	}

	/**
	 * Client IP. CF-Connecting-IP is only honoured when the origin accepts traffic from Cloudflare
	 * alone (see infra/godaddy/htaccess.production) — otherwise it's attacker-controlled.
	 */
	public static function client_ip(): string {
		$trust_cf = defined( 'ROOTBOUND_BEHIND_CLOUDFLARE' ) && ROOTBOUND_BEHIND_CLOUDFLARE;
		foreach ( $trust_cf ? array( 'HTTP_CF_CONNECTING_IP', 'REMOTE_ADDR' ) : array( 'REMOTE_ADDR' ) as $h ) {
			$ip = isset( $_SERVER[ $h ] ) ? sanitize_text_field( wp_unslash( $_SERVER[ $h ] ) ) : '';
			if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
				return $ip;
			}
		}
		return '0.0.0.0';
	}
}
