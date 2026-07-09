<?php

namespace Rootbound\Tests\Unit;

use Rootbound\Core\Shipping\ShipWindow;
use PHPUnit\Framework\TestCase;

final class ShipWindowTest extends TestCase {

	private static function at( string $s ): \DateTimeImmutable {
		return new \DateTimeImmutable( $s, new \DateTimeZone( 'America/Detroit' ) );
	}
