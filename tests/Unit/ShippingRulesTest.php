<?php

namespace Rootbound\Tests\Unit;

use Rootbound\Core\Shipping\ClimateGuard;
use Rootbound\Core\Shipping\PlantBoxing;
use Rootbound\Core\Shipping\StateRestrictions;
use Rootbound\Core\Shipping\ZoneDistance;
use PHPUnit\Framework\TestCase;

final class ShippingRulesTest extends TestCase {

	/* ---- Climate ---- */

	public function test_minnesota_january_is_held_with_heat_pack(): void {
		$c = ( new ClimateGuard() )->assess( 'MN', 1 );
		$this->assertTrue( $c['hold'] );
		$this->assertSame( 'heat_pack', $c['protection'] );
	}

	public function test_michigan_november_gets_heat_pack_without_hold(): void {
		$c = ( new ClimateGuard() )->assess( 'mi', 11 );
		$this->assertFalse( $c['hold'] );
		$this->assertSame( 'heat_pack', $c['protection'] );
		$this->assertSame( ClimateGuard::HEAT_PACK_FEE, $c['fee_per_box'] );
	}

	public function test_texas_july_gets_insulated_liner(): void {
		$c = ( new ClimateGuard() )->assess( 'TX', 7 );
		$this->assertSame( 'insulated_liner', $c['protection'] );
		$this->assertSame( ClimateGuard::LINER_FEE, $c['fee_per_box'] );
	}

	public function test_mild_month_needs_nothing(): void {
		$c = ( new ClimateGuard() )->assess( 'CA', 4 );
		$this->assertNull( $c['protection'] );
		$this->assertSame( 0.0, $c['fee_per_box'] );
	}

	public function test_unknown_state_defaults_to_temperate(): void {
		$this->assertSame( 'temperate', ClimateGuard::band( 'ZZ' ) );
	}

	public function test_invalid_month_rejected(): void {
		$this->expectException( \InvalidArgumentException::class );
		( new ClimateGuard() )->assess( 'MI', 13 );
	}

	/* ---- Zones ---- */

	public function test_in_state_is_zone_2(): void {
		$this->assertSame( 2, ZoneDistance::zone( 'MI', 'mi' ) );
	}
