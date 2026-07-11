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

	public function test_neighbouring_state_is_near(): void {
		$this->assertLessThanOrEqual( 4, ZoneDistance::zone( 'MI', 'OH' ) );
	}

	public function test_cross_country_is_far(): void {
		$this->assertSame( 8, ZoneDistance::zone( 'MI', 'CA' ) );
		$this->assertTrue( ZoneDistance::is_priority( ZoneDistance::zone( 'MI', 'CA' ) ) );
	}

	public function test_distance_is_symmetric_and_plausible(): void {
		$a = ZoneDistance::miles( 'MI', 'TX' );
		$this->assertEqualsWithDelta( $a, ZoneDistance::miles( 'TX', 'MI' ), 0.001 );
		$this->assertGreaterThan( 900, $a );
		$this->assertLessThan( 1400, $a );
	}

	public function test_unknown_destination_prices_as_farthest_zone(): void {
		$this->assertSame( 8, ZoneDistance::zone( 'MI', 'GU' ) );
	}

	public function test_transit_never_exceeds_four_days(): void {
		foreach ( range( 1, 8 ) as $z ) {
			$this->assertLessThanOrEqual( 4, ZoneDistance::transit_days( $z )[1] );
		}
	}

	/* ---- Boxing ---- */

	public function test_small_pots_share_boxes(): void {
		$b = new PlantBoxing();
		$this->assertSame( array( 'small' => 1 ), $b->boxes( array( array( 'pot_inches' => 4, 'qty' => 4 ) ) ) );
		$this->assertSame( array( 'small' => 2 ), $b->boxes( array( array( 'pot_inches' => 4, 'qty' => 5 ) ) ) );
	}

	public function test_six_inch_pots_take_two_slots(): void {
		$b = new PlantBoxing();
		$this->assertSame( array( 'small' => 1 ), $b->boxes( array( array( 'pot_inches' => 6, 'qty' => 1 ), array( 'pot_inches' => 4, 'qty' => 2 ) ) ) );
	}

	public function test_trees_ship_alone(): void {
		$b = new PlantBoxing();
		$this->assertSame( array( 'medium' => 1, 'large' => 2 ), $b->boxes( array( array( 'pot_inches' => 10, 'qty' => 2 ), array( 'pot_inches' => 8, 'qty' => 1 ) ) ) );
	}

	public function test_price_by_zone_and_protection(): void {
		$b = new PlantBoxing();
		$this->assertEqualsWithDelta( 9.95, $b->price( array( 'small' => 1 ), 1 ), 0.001 );
		// small zone 5: 9.95 + 4×1.10 = 14.35; + 4.50 heat pack = 18.85
		$this->assertEqualsWithDelta( 18.85, $b->price( array( 'small' => 1 ), 5, 4.50 ), 0.001 );
		$this->assertSame( 3, PlantBoxing::box_count( array( 'small' => 1, 'large' => 2 ) ) );
	}

	/* ---- Restrictions ---- */

	public function test_restricted_items_are_listed(): void {
		$items = array(
			array( 'name' => 'Meyer Lemon Tree', 'restricted' => array( 'CA', 'az' ) ),
			array( 'name' => 'Golden Pothos', 'restricted' => array() ),
		);
		$this->assertSame( array( 'Meyer Lemon Tree' ), StateRestrictions::blocked( $items, 'az' ) );
		$this->assertSame( array(), StateRestrictions::blocked( $items, 'MI' ) );
		$this->assertSame( array(), StateRestrictions::blocked( $items, '' ) );
	}

	public function test_restriction_message_grammar(): void {
		$this->assertStringContainsString( 'remove it', StateRestrictions::message( array( 'Lemon' ), 'ca' ) );
		$this->assertStringContainsString( 'Lemon and Lime can\'t be shipped to CA', StateRestrictions::message( array( 'Lemon', 'Lime' ), 'ca' ) );
	}
}
