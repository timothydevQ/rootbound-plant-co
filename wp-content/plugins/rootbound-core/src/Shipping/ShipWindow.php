<?php
/**
 * When can a live plant safely leave the greenhouse? (pure, unit tested)
 *
 * Plants ship only on configured weekdays (default Mon–Wed) and only if the slowest
 * transit still lands by Friday — a box that sits in a carrier depot over a weekend is
 * a dead plant. Orders after the cutoff hour roll to the next ship day; holidays are skipped.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Shipping;

final class ShipWindow {

	/**
	 * @param list<int>    $ship_days   ISO weekdays plants may ship (1 = Mon … 7 = Sun).
	 * @param int          $cutoff_hour Orders placed at/after this hour ship the next eligible day.
	 * @param list<string> $holidays    Y-m-d dates with no shipping or delivery.
	 */
	public function __construct(
		private array $ship_days = array( 1, 2, 3 ),
		private int $cutoff_hour = 12,
		private array $holidays = array()
	) {
		if ( array() === $this->ship_days ) {
			throw new \InvalidArgumentException( 'At least one ship day is required.' );
		}
	}
