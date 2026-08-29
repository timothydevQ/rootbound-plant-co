<?php
/**
 * Cloudflare Turnstile verification (privacy-friendly CAPTCHA alternative).
 * Keys come from Terraform (`cloudflare_turnstile_widget`) via wp-config constants.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Security;

defined( 'ABSPATH' ) || exit;

final class Turnstile {

	public static function configured(): bool {
		return defined( 'ROOTBOUND_TURNSTILE_SITE_KEY' ) && ROOTBOUND_TURNSTILE_SITE_KEY
			&& defined( 'ROOTBOUND_TURNSTILE_SECRET' ) && ROOTBOUND_TURNSTILE_SECRET;
	}

	public static function verify( string $token, string $ip ): bool {
		if ( '' === $token || strlen( $token ) > 2048 ) {
			return false;
		}
		$res = wp_remote_post(
			'https://challenges.cloudflare.com/turnstile/v0/siteverify',
			array(
				'timeout' => 5,
				'body'    => array(
