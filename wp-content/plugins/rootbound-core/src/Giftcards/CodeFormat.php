<?php
/**
 * Gift card codes: RB-XXXX-XXXX-XXXX in Crockford Base32 with a check character (pure, unit tested).
 *
 *  - Crockford alphabet drops I, L, O, U, so codes survive being read aloud or handwritten.
 *  - normalize() maps the usual typos back (O→0, I/L→1) and strips spaces/dashes.
 *  - The last character is a weighted mod-32 checksum, so a mistyped code is rejected
 *    instantly, without a database lookup (and without giving brute-forcers a free oracle).
 *  - 11 random symbols ≈ 55 bits of entropy.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Giftcards;

final class CodeFormat {

	public const ALPHABET = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';
	public const PREFIX   = 'RB';
	private const BODY    = 11;

	/** @param callable(int):string|null $random_bytes Injected for deterministic tests. */
	public static function generate( ?callable $random_bytes = null ): string {
		$random_bytes = $random_bytes ?? 'random_bytes';
		$bytes        = $random_bytes( self::BODY );
		$body         = '';
		for ( $i = 0; $i < self::BODY; $i++ ) {
			$body .= self::ALPHABET[ ord( $bytes[ $i ] ) % 32 ];
		}
		return self::format( $body . self::check_char( $body ) );
	}

	/** Uppercase, strip prefix/separators, map ambiguous letters. Returns the 12-char raw code. */
	public static function normalize( string $input ): string {
		$s = strtoupper( preg_replace( '/[\s\-_]/', '', $input ) ?? '' );
		if ( str_starts_with( $s, self::PREFIX ) && 14 === strlen( $s ) ) {
			$s = substr( $s, 2 );
		}
		return strtr(
			$s,
			array(
				'O' => '0',
				'I' => '1',
				'L' => '1',
			)
		);
	}

	public static function is_valid( string $input ): bool {
		$raw = self::normalize( $input );
		if ( 12 !== strlen( $raw ) || strspn( $raw, self::ALPHABET ) !== 12 ) {
			return false;
		}
		return self::check_char( substr( $raw, 0, self::BODY ) ) === $raw[ self::BODY ];
	}

	/** RB-XXXX-XXXX-XXXX */
	public static function format( string $raw ): string {
		$raw = self::normalize( $raw );
		return self::PREFIX . '-' . implode( '-', str_split( $raw, 4 ) );
	}

	/** Last 4 characters for display ("ending in 7KQ2") — never show the full code after issue. */
	public static function last4( string $input ): string {
		return substr( self::normalize( $input ), -4 );
	}

	/** Stored instead of the code itself; a database leak doesn't leak spendable codes. */
	public static function hash( string $input, string $pepper ): string {
		return hash_hmac( 'sha256', self::normalize( $input ), $pepper );
	}

	private static function check_char( string $body ): string {
		$sum = 0;
		foreach ( str_split( $body ) as $i => $c ) {
			$sum += ( $i + 1 ) * strpos( self::ALPHABET, $c );
		}
		return self::ALPHABET[ $sum % 32 ];
	}
}
