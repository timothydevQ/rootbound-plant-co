<?php
/**
 * Decides seasonal protection for live plants by destination state and month (pure, unit tested).
 *
 *   cold risk → heat pack in the box (fee per box)
 *   heat risk → insulated liner (fee per box)
 *   extreme cold (deep winter, coldest states) → hold the shipment until the customer opts in
 *
 * Bands are a deliberately coarse, editable approximation of US climate — the point is a
 * deterministic, testable rule the business can tune (filter `rootbound_climate_band`).
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Shipping;

final class ClimateGuard {

	public const HEAT_PACK_FEE = 4.50;
	public const LINER_FEE     = 3.50;

	/** @var array<string,list<string>> */
	private const BANDS = array(
		'very_cold' => array( 'AK', 'MN', 'ND', 'SD', 'WI', 'MT', 'WY', 'ME', 'VT', 'NH' ),
		'cold'      => array( 'MI', 'IA', 'NE', 'CO', 'ID', 'UT', 'NY', 'MA', 'CT', 'RI', 'PA', 'OH', 'IN', 'IL' ),
		'temperate' => array( 'WA', 'OR', 'NJ', 'DE', 'MD', 'DC', 'VA', 'WV', 'KY', 'TN', 'NC', 'MO', 'KS', 'CA', 'NM', 'AR' ),
		'hot'       => array( 'TX', 'FL', 'LA', 'MS', 'AL', 'GA', 'SC', 'AZ', 'NV', 'OK' ),
		'tropical'  => array( 'HI', 'PR' ),
	);

	/** band => [cold-risk months, heat-risk months, hold months] */
	private const RISK = array(
		'very_cold' => array( array( 10, 11, 12, 1, 2, 3, 4 ), array(), array( 12, 1, 2 ) ),
		'cold'      => array( array( 11, 12, 1, 2, 3 ), array( 7 ), array() ),
		'temperate' => array( array( 12, 1, 2 ), array( 7, 8 ), array() ),
		'hot'       => array( array( 1 ), array( 5, 6, 7, 8, 9 ), array() ),
		'tropical'  => array( array(), array( 6, 7, 8, 9 ), array() ),
	);

	public static function band( string $state ): string {
		$state = strtoupper( trim( $state ) );
		foreach ( self::BANDS as $band => $states ) {
			if ( in_array( $state, $states, true ) ) {
				return $band;
			}
		}
		return 'temperate';
	}

	/**
	 * @return array{band:string,protection:?string,fee_per_box:float,hold:bool,note:string}
	 */
	public function assess( string $state, int $month, ?string $band_override = null ): array {
		if ( $month < 1 || $month > 12 ) {
			throw new \InvalidArgumentException( 'Month must be 1–12.' );
		}
		$band                   = $band_override ?? self::band( $state );
		[ $cold, $heat, $hold ] = self::RISK[ $band ] ?? self::RISK['temperate'];

		if ( in_array( $month, $hold, true ) ) {
			return array(
				'band'        => $band,
				'protection'  => 'heat_pack',
				'fee_per_box' => self::HEAT_PACK_FEE,
				'hold'        => true,
				'note'        => 'Deep-winter hold: we\'ll ship on the next mild week, or now with a heat pack if you choose.',
			);
		}
		if ( in_array( $month, $cold, true ) ) {
			return array(
				'band'        => $band,
				'protection'  => 'heat_pack',
				'fee_per_box' => self::HEAT_PACK_FEE,
				'hold'        => false,
				'note'        => 'A heat pack keeps roots above freezing in transit.',
			);
		}
		if ( in_array( $month, $heat, true ) ) {
			return array(
				'band'        => $band,
				'protection'  => 'insulated_liner',
				'fee_per_box' => self::LINER_FEE,
				'hold'        => false,
				'note'        => 'An insulated liner keeps leaves from scorching in a hot truck.',
			);
		}
		return array(
			'band'        => $band,
			'protection'  => null,
			'fee_per_box' => 0.0,
			'hold'        => false,
			'note'        => '',
		);
	}
}
