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

	private function is_business_day( \DateTimeImmutable $d ): bool {
		return (int) $d->format( 'N' ) <= 5 && ! in_array( $d->format( 'Y-m-d' ), $this->holidays, true );
	}

	/** Adds carrier business days (Mon–Fri, no holidays). */
	public function add_business_days( \DateTimeImmutable $from, int $days ): \DateTimeImmutable {
		$d = $from;
		while ( $days > 0 ) {
			$d = $d->modify( '+1 day' );
			if ( $this->is_business_day( $d ) ) {
				--$days;
			}
		}
		return $d;
	}

	/** True if a box shipped on $ship_date arrives within the same work week. */
	public function lands_before_weekend( \DateTimeImmutable $ship_date, int $max_transit_days ): bool {
		$arrival = $this->add_business_days( $ship_date, $max_transit_days );
		// Same ISO week, and no weekend between ship and arrival.
		return $arrival->format( 'o-W' ) === $ship_date->format( 'o-W' );
	}

	/**
	 * Next date a plant can safely ship for an order placed at $now.
	 */
	public function next_ship_date( \DateTimeImmutable $now, int $max_transit_days = 3 ): \DateTimeImmutable {
		$day = $now->setTime( 0, 0 );
		if ( (int) $now->format( 'G' ) >= $this->cutoff_hour ) {
			$day = $day->modify( '+1 day' );
		}
		for ( $i = 0; $i < 60; $i++ ) {
			if (
				in_array( (int) $day->format( 'N' ), $this->ship_days, true )
				&& $this->is_business_day( $day )
				&& $this->lands_before_weekend( $day, $max_transit_days )
			) {
				return $day;
			}
			$day = $day->modify( '+1 day' );
		}
		throw new \RuntimeException( 'No safe ship date within 60 days — check ship_days, holidays and transit.' );
	}

	/**
	 * @return array{ship:\DateTimeImmutable,from:\DateTimeImmutable,to:\DateTimeImmutable}
	 */
	public function delivery_window( \DateTimeImmutable $now, int $min_transit, int $max_transit ): array {
		$ship = $this->next_ship_date( $now, $max_transit );
		return array(
			'ship' => $ship,
			'from' => $this->add_business_days( $ship, max( 1, $min_transit ) ),
			'to'   => $this->add_business_days( $ship, max( $min_transit, $max_transit ) ),
		);
	}

	/** Customer-facing countdown: seconds left before today's cutoff, or null if today isn't a ship day. */
	public function seconds_to_cutoff( \DateTimeImmutable $now, int $max_transit_days = 3 ): ?int {
		$today = $now->setTime( 0, 0 );
		if ( (int) $now->format( 'G' ) >= $this->cutoff_hour || $this->next_ship_date( $now, $max_transit_days )->format( 'Y-m-d' ) !== $today->format( 'Y-m-d' ) ) {
			return null;
		}
		return $now->setTime( $this->cutoff_hour, 0 )->getTimestamp() - $now->getTimestamp();
	}
}
