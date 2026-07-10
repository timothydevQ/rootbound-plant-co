<?php

namespace Rootbound\Tests\Unit;

use Rootbound\Core\Shipping\ShipWindow;
use PHPUnit\Framework\TestCase;

final class ShipWindowTest extends TestCase {

	private static function at( string $s ): \DateTimeImmutable {
		return new \DateTimeImmutable( $s, new \DateTimeZone( 'America/Detroit' ) );
	}

	public function test_monday_morning_ships_same_day(): void {
		$sw = new ShipWindow();
		$this->assertSame( '2026-12-07', $sw->next_ship_date( self::at( '2026-12-07 09:00' ) )->format( 'Y-m-d' ) );
	}

	public function test_after_cutoff_rolls_to_next_day(): void {
		$sw = new ShipWindow();
		$this->assertSame( '2026-12-08', $sw->next_ship_date( self::at( '2026-12-07 12:00' ) )->format( 'Y-m-d' ) );
	}
