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

	public function test_wednesday_afternoon_waits_until_monday(): void {
		$sw = new ShipWindow();
		$this->assertSame( '2026-12-14', $sw->next_ship_date( self::at( '2026-12-09 15:30' ) )->format( 'Y-m-d' ) );
	}

	public function test_weekend_order_ships_monday(): void {
		$sw = new ShipWindow();
		$this->assertSame( '2026-12-07', $sw->next_ship_date( self::at( '2026-12-05 10:00' ) )->format( 'Y-m-d' ) );
	}

	public function test_long_transit_skips_wednesday(): void {
		// Wed + 3 business days = Mon → would sit in a depot over the weekend; next safe day is Mon.
		$sw = new ShipWindow();
		$this->assertSame( '2026-12-14', $sw->next_ship_date( self::at( '2026-12-09 08:00' ), 3 )->format( 'Y-m-d' ) );
		// With 2-day transit, Wednesday is fine (arrives Friday).
		$this->assertSame( '2026-12-09', $sw->next_ship_date( self::at( '2026-12-09 08:00' ), 2 )->format( 'Y-m-d' ) );
	}

	public function test_holiday_is_skipped(): void {
		$sw = new ShipWindow( array( 1, 2, 3 ), 12, array( '2026-12-07' ) );
		$this->assertSame( '2026-12-08', $sw->next_ship_date( self::at( '2026-12-07 08:00' ) )->format( 'Y-m-d' ) );
	}

	public function test_delivery_window_counts_business_days(): void {
		$w = ( new ShipWindow() )->delivery_window( self::at( '2026-12-07 08:00' ), 2, 3 );
		$this->assertSame( '2026-12-07', $w['ship']->format( 'Y-m-d' ) );
		$this->assertSame( '2026-12-09', $w['from']->format( 'Y-m-d' ) );
		$this->assertSame( '2026-12-10', $w['to']->format( 'Y-m-d' ) );
	}

	public function test_lands_before_weekend(): void {
		$sw = new ShipWindow();
		$this->assertTrue( $sw->lands_before_weekend( self::at( '2026-12-07' ), 4 ) );  // Mon → Fri
		$this->assertFalse( $sw->lands_before_weekend( self::at( '2026-12-07' ), 5 ) ); // Mon → next Mon
	}

	public function test_seconds_to_cutoff(): void {
		$sw = new ShipWindow();
		$this->assertSame( 2 * 3600 + 15 * 60, $sw->seconds_to_cutoff( self::at( '2026-12-07 09:45' ) ) );
		$this->assertNull( $sw->seconds_to_cutoff( self::at( '2026-12-07 13:00' ) ) );  // past cutoff
		$this->assertNull( $sw->seconds_to_cutoff( self::at( '2026-12-10 09:00' ) ) );  // Thursday: not a ship day
	}

	public function test_empty_ship_days_rejected(): void {
		$this->expectException( \InvalidArgumentException::class );
		new ShipWindow( array() );
	}

	public function test_impossible_schedule_throws_instead_of_looping(): void {
		$this->expectException( \RuntimeException::class );
		( new ShipWindow( array( 3 ) ) )->next_ship_date( self::at( '2026-12-07 08:00' ), 3 ); // Wed-only, 3-day transit
	}
}
