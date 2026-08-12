<?php

namespace Rootbound\Tests\Unit;

use Rootbound\Core\Checkout\AddressRules;
use Rootbound\Core\Conversion\BundleDiscount;
use Rootbound\Core\Giftcards\CodeFormat;
use Rootbound\Core\Security\RateLimiter;
use Rootbound\Tests\Support\MemoryStore;
use PHPUnit\Framework\TestCase;

final class CommerceTest extends TestCase {

	/* ---- Bundles ---- */

	public function test_no_discount_below_first_tier(): void {
		$r = ( new BundleDiscount( array( 3 => 10, 5 => 15 ) ) )->calculate( array( array( 'price' => 20, 'qty' => 2 ) ) );
		$this->assertSame( 0.0, $r['discount'] );
		$this->assertSame( 1, $r['next_units'] );
		$this->assertSame( 10.0, $r['next_pct'] );
	}
