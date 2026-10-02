<?php
/**
 * Packs plants into the shop's real box sizes and prices them by zone (pure, unit tested).
 *
 * Live plants ship upright in sized boxes, not by dimensional weight of a generic carton:
 *   small  box: up to 4 × 4" pots  (or 2 × 6")      — the pot "slots" model below
 *   medium box: 1 × 8" pot
 *   large  box: 1 × 10"+ pot (trees)
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Shipping;

final class PlantBoxing {

	/** Base price per box by box type, and the per-zone increment. */
	private const PRICES = array(
		'small'  => array(
			'base'     => 9.95,
			'per_zone' => 1.10,
		),
		'medium' => array(
			'base'     => 16.95,
			'per_zone' => 2.25,
		),
		'large'  => array(
			'base'     => 29.95,
			'per_zone' => 4.50,
		),
	);

	private const SMALL_BOX_SLOTS = 4; // a 4" pot uses 1 slot, a 6" pot uses 2

	/**
	 * @param list<array{pot_inches:int,qty:int}> $items Non-plant items (gift cards) excluded upstream.
	 * @return array<string,int> box type => count
	 */
	public function boxes( array $items ): array {
		$boxes = array(
			'small'  => 0,
			'medium' => 0,
			'large'  => 0,
		);
		$slots = 0;
		foreach ( $items as $item ) {
			$qty = max( 0, (int) $item['qty'] );
			$pot = (int) $item['pot_inches'];
			if ( $pot >= 10 ) {
				$boxes['large'] += $qty;
			} elseif ( $pot >= 8 ) {
				$boxes['medium'] += $qty;
			} else {
				$slots += $qty * ( $pot >= 6 ? 2 : 1 );
			}
		}
		$boxes['small'] = (int) ceil( $slots / self::SMALL_BOX_SLOTS );
		return array_filter( $boxes );
	}

	/**
	 * @param array<string,int> $boxes
	 */
	public function price( array $boxes, int $zone, float $protection_fee_per_box = 0.0 ): float {
		$zone  = max( 1, min( 8, $zone ) );
		$total = 0.0;
		foreach ( $boxes as $type => $count ) {
			$p      = self::PRICES[ $type ] ?? self::PRICES['small'];
			$total += $count * ( $p['base'] + ( $zone - 1 ) * $p['per_zone'] + $protection_fee_per_box );
		}
		return round( $total, 2 );
	}

	/** @param array<string,int> $boxes */
	public static function box_count( array $boxes ): int {
		return array_sum( $boxes );
	}
}
