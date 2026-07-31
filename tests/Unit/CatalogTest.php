<?php

namespace Rootbound\Tests\Unit;

use Rootbound\Core\Catalog\CareProfile;
use Rootbound\Core\Catalog\PlantFinder;
use PHPUnit\Framework\TestCase;

final class CatalogTest extends TestCase {

	/** @return array<int,CareProfile> */
	private function catalog(): array {
		return array(
			1 => new CareProfile( 'low', 'medium', 1, false, 4 ),     // pothos
			2 => new CareProfile( 'low', 'low', 1, false, 6 ),        // snake plant
			3 => new CareProfile( 'medium', 'high', 3, true, 6 ),     // calathea
			4 => new CareProfile( 'medium', 'medium', 1, true, 4 ),   // spider plant
			5 => new CareProfile( 'medium', 'low', 1, true, 4 ),      // peperomia
			6 => new CareProfile( 'bright', 'medium', 3, false, 10 ), // fiddle leaf fig
		);
	}

	public function test_profile_validation(): void {
		$this->expectException( \InvalidArgumentException::class );
		new CareProfile( 'sunny', 'low', 1, true, 4 );
	}

	public function test_from_array_is_lenient(): void {
		$this->assertNull( CareProfile::from_array( 'nope' ) );
		$this->assertNull( CareProfile::from_array( array( 'light' => 'low', 'water' => 'low', 'difficulty' => 9, 'pot_inches' => 4 ) ) );
		$p = CareProfile::from_array( array( 'light' => 'low', 'water' => 'low', 'difficulty' => '1', 'pet_safe' => 'true', 'pot_inches' => '6' ) );
		$this->assertNotNull( $p );
		$this->assertTrue( $p->pet_safe );
		$this->assertSame( 6, $p->pot_inches );
	}

	public function test_badges(): void {
		$keys = array_column( ( new CareProfile( 'low', 'low', 1, true, 4 ) )->badges(), 'key' );
		$this->assertSame( array( 'pet-safe', 'easy', 'low-light' ), $keys );
		$this->assertSame( array(), ( new CareProfile( 'bright', 'high', 3, false, 10 ) )->badges() );
	}

	public function test_pets_filter_is_absolute(): void {
		$recs = ( new PlantFinder() )->recommend( $this->catalog(), array( 'light' => 'bright', 'pets' => true, 'experience' => 'expert', 'away' => false ), 10 );
		$this->assertSame( array( 3, 4, 5 ), array_values( array_intersect( array( 3, 4, 5 ), array_column( $recs, 'id' ) ) ) );
		$this->assertNotContains( 1, array_column( $recs, 'id' ) );
		$this->assertNotContains( 6, array_column( $recs, 'id' ) );
	}

	public function test_never_recommends_plants_needing_more_light(): void {
		$recs = ( new PlantFinder() )->recommend( $this->catalog(), array( 'light' => 'low', 'pets' => false, 'experience' => 'expert', 'away' => false ), 10 );
		$this->assertSame( array( 1, 2 ), array_column( $recs, 'id' ) );
	}

	public function test_beginner_who_travels_gets_low_water_easy_plant_first(): void {
		$recs = ( new PlantFinder() )->recommend( $this->catalog(), array( 'light' => 'medium', 'pets' => true, 'experience' => 'beginner', 'away' => true ), 3 );
		$this->assertSame( 5, $recs[0]['id'] ); // peperomia: medium light, low water, easy, pet-safe
		$this->assertContains( 'Fine if you travel — water every few weeks', $recs[0]['reasons'] );
		$this->assertContains( 'Non-toxic to cats and dogs', $recs[0]['reasons'] );
	}

	public function test_beginner_is_steered_away_from_expert_plants(): void {
		$recs = ( new PlantFinder() )->recommend( $this->catalog(), array( 'light' => 'medium', 'pets' => true, 'experience' => 'beginner', 'away' => false ), 3 );
		$this->assertSame( 3, end( $recs )['id'] ); // calathea (expert) ranks last
	}

	public function test_limit_and_validation(): void {
		$this->assertCount( 1, ( new PlantFinder() )->recommend( $this->catalog(), array( 'light' => 'bright', 'experience' => 'some' ), 1 ) );
		$this->expectException( \InvalidArgumentException::class );
		( new PlantFinder() )->recommend( $this->catalog(), array( 'light' => 'dark', 'experience' => 'some' ) );
	}
}
