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
