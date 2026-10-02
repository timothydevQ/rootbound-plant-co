<?php
/**
 * Approximate carrier zone (1–8) from origin → destination state, using great-circle
 * distance between state centroids and USPS-style distance bands (pure, unit tested).
 *
 * Real carriers zone by ZIP3 pairs; state centroids get within a zone almost everywhere
 * and keep the table tiny. Swap in a ZIP3 chart via the `rootbound_zone` filter if needed.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Shipping;

final class ZoneDistance {

	/** Approximate geographic centroids: state => [lat, lon]. */
	private const CENTROIDS = array(
		'AL' => array( 32.8, -86.8 ),
		'AK' => array( 64.2, -149.5 ),
		'AZ' => array( 34.3, -111.7 ),
		'AR' => array( 34.9, -92.4 ),
		'CA' => array( 37.2, -119.5 ),
		'CO' => array( 39.0, -105.5 ),
		'CT' => array( 41.6, -72.7 ),
		'DE' => array( 39.0, -75.5 ),
		'DC' => array( 38.9, -77.0 ),
		'FL' => array( 28.6, -82.4 ),
		'GA' => array( 32.7, -83.4 ),
		'HI' => array( 20.8, -156.3 ),
		'ID' => array( 44.4, -114.6 ),
		'IL' => array( 40.0, -89.2 ),
		'IN' => array( 39.9, -86.3 ),
		'IA' => array( 42.1, -93.5 ),
		'KS' => array( 38.5, -98.4 ),
		'KY' => array( 37.5, -85.3 ),
		'LA' => array( 31.1, -92.0 ),
		'ME' => array( 45.4, -69.2 ),
		'MD' => array( 39.0, -76.8 ),
		'MA' => array( 42.3, -71.8 ),
		'MI' => array( 44.3, -85.4 ),
		'MN' => array( 46.3, -94.3 ),
		'MS' => array( 32.7, -89.7 ),
		'MO' => array( 38.4, -92.5 ),
		'MT' => array( 47.0, -109.6 ),
		'NE' => array( 41.5, -99.8 ),
		'NV' => array( 39.3, -116.6 ),
		'NH' => array( 43.7, -71.6 ),
		'NJ' => array( 40.2, -74.7 ),
		'NM' => array( 34.4, -106.1 ),
		'NY' => array( 42.9, -75.5 ),
		'NC' => array( 35.6, -79.4 ),
		'ND' => array( 47.5, -100.5 ),
		'OH' => array( 40.3, -82.8 ),
		'OK' => array( 35.6, -97.5 ),
		'OR' => array( 43.9, -120.6 ),
		'PA' => array( 40.9, -77.8 ),
		'RI' => array( 41.7, -71.5 ),
		'SC' => array( 33.9, -80.9 ),
		'SD' => array( 44.4, -100.2 ),
		'TN' => array( 35.9, -86.4 ),
		'TX' => array( 31.5, -99.3 ),
		'UT' => array( 39.3, -111.7 ),
		'VT' => array( 44.1, -72.7 ),
		'VA' => array( 37.5, -78.9 ),
		'WA' => array( 47.4, -120.5 ),
		'WV' => array( 38.6, -80.6 ),
		'WI' => array( 44.6, -89.9 ),
		'WY' => array( 43.0, -107.6 ),
		'PR' => array( 18.2, -66.5 ),
	);

	/** Upper mile bound for zones 1–7; anything farther is zone 8. */
	private const BANDS = array(
		1 => 50,
		2 => 150,
		3 => 300,
		4 => 600,
		5 => 1000,
		6 => 1400,
		7 => 1800,
	);

	public static function miles( string $from_state, string $to_state ): float {
		$a = self::CENTROIDS[ strtoupper( $from_state ) ] ?? null;
		$b = self::CENTROIDS[ strtoupper( $to_state ) ] ?? null;
		if ( ! $a || ! $b ) {
			throw new \InvalidArgumentException( "Unknown state: {$from_state} or {$to_state}" ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- pure domain class; message is never rendered as HTML
		}
		[ $lat1, $lon1 ] = array_map( 'deg2rad', $a );
		[ $lat2, $lon2 ] = array_map( 'deg2rad', $b );
		$h               = sin( ( $lat2 - $lat1 ) / 2 ) ** 2 + cos( $lat1 ) * cos( $lat2 ) * sin( ( $lon2 - $lon1 ) / 2 ) ** 2;
		return 3958.8 * 2 * asin( min( 1.0, sqrt( $h ) ) );
	}

	public static function zone( string $from_state, string $to_state ): int {
		if ( strtoupper( $from_state ) === strtoupper( $to_state ) ) {
			return 2; // in-state: a state's own centroid distance is 0, but deliveries still travel
		}
		try {
			$miles = self::miles( $from_state, $to_state );
		} catch ( \InvalidArgumentException ) {
			return 8; // territories / military addresses: price as the farthest zone
		}
		foreach ( self::BANDS as $zone => $max ) {
			if ( $miles <= $max ) {
				return $zone;
			}
		}
		return 8;
	}

	/**
	 * Transit days per zone (min, max). Zones 7–8 are upgraded to a priority service so even the
	 * farthest box arrives within 4 business days — the longest a plant should spend in the dark.
	 *
	 * @return array{0:int,1:int}
	 */
	public static function transit_days( int $zone ): array {
		return match ( true ) {
			$zone <= 2 => array( 1, 2 ),
			$zone <= 4 => array( 2, 3 ),
			default    => array( 3, 4 ),
		};
	}

	/** Far zones ship priority (faster, pricier). */
	public static function is_priority( int $zone ): bool {
		return $zone >= 7;
	}
}
