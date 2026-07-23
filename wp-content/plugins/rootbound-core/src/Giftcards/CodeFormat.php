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
