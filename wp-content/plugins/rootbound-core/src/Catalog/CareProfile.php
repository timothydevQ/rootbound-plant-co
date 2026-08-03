<?php
/**
 * Structured plant care data stored on each product (`_rb_care` meta). Pure + validated, so the
 * same profile drives the Plant Finder, the care tab, catalog badges and care-reminder emails.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Catalog;

final class CareProfile {

	public const LIGHT    = array( 'low', 'medium', 'bright' );
	public const WATER    = array( 'low', 'medium', 'high' );
	public const HUMIDITY = array( 'low', 'medium', 'high' );

	public function __construct(
		public readonly string $light,
		public readonly string $water,
		public readonly int $difficulty,
		public readonly bool $pet_safe,
		public readonly int $pot_inches,
		public readonly string $humidity = 'medium'
	) {
		if ( ! in_array( $light, self::LIGHT, true ) || ! in_array( $water, self::WATER, true ) || ! in_array( $humidity, self::HUMIDITY, true ) ) {
