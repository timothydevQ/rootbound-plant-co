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
