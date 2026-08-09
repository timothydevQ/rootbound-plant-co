<?php
/**
 * "Mix & match" tiered bundle discount (pure, unit tested).
 * e.g. tiers {3: 10, 5: 15} → 3+ eligible plants save 10%, 5+ save 15%.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Conversion;

final class BundleDiscount {

	/** @var array<int,float> units => percent, ascending */
	private array $tiers;

	/** @param array<int|string,int|float> $tiers */
	public function __construct( array $tiers ) {
		$clean = array();
		foreach ( $tiers as $units => $pct ) {
			$units = (int) $units;
			$pct   = (float) $pct;
			if ( $units >= 2 && $pct > 0 && $pct < 100 ) {
				$clean[ $units ] = $pct;
			}
