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
		}
		ksort( $clean );
		$this->tiers = $clean;
	}

	/**
	 * @param list<array{price:float,qty:int}> $eligible Eligible cart lines (unit price excl. tax).
	 * @return array{units:int,pct:float,discount:float,next_units:?int,next_pct:?float}
	 */
	public function calculate( array $eligible ): array {
		$units    = 0;
		$subtotal = 0.0;
		foreach ( $eligible as $line ) {
			$qty       = max( 0, (int) $line['qty'] );
			$units    += $qty;
			$subtotal += $qty * max( 0.0, (float) $line['price'] );
		}

		$pct  = 0.0;
		$next = null;
		foreach ( $this->tiers as $min => $tier_pct ) {
			if ( $units >= $min ) {
				$pct = $tier_pct;
			} elseif ( null === $next ) {
				$next = array( $min, $tier_pct );
			}
		}

		return array(
			'units'      => $units,
			'pct'        => $pct,
			'discount'   => round( $subtotal * $pct / 100, 2 ),
			'next_units' => $next ? $next[0] - $units : null,
			'next_pct'   => $next ? $next[1] : null,
		);
	}
}
