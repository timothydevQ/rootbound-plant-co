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

	public function test_tiers_apply_to_whole_eligible_subtotal(): void {
		$b = new BundleDiscount( array( '5' => 15, '3' => 10 ) ); // unsorted input
		$r = $b->calculate( array( array( 'price' => 18, 'qty' => 2 ), array( 'price' => 34, 'qty' => 1 ) ) );
		$this->assertSame( 10.0, $r['pct'] );
		$this->assertEqualsWithDelta( 7.0, $r['discount'], 0.001 ); // 70 × 10%
		$this->assertSame( 2, $r['next_units'] );
		$r = $b->calculate( array( array( 'price' => 16, 'qty' => 6 ) ) );
		$this->assertSame( 15.0, $r['pct'] );
		$this->assertNull( $r['next_units'] );
	}

	public function test_invalid_tiers_are_ignored(): void {
		$r = ( new BundleDiscount( array( 1 => 50, 3 => 150, 4 => 0 ) ) )->calculate( array( array( 'price' => 10, 'qty' => 9 ) ) );
		$this->assertSame( 0.0, $r['discount'] );
	}

	/* ---- Gift card codes ---- */

	public function test_generated_codes_are_valid_and_formatted(): void {
		for ( $i = 0; $i < 200; $i++ ) {
			$code = CodeFormat::generate();
			$this->assertMatchesRegularExpression( '/^RB-[0-9A-HJKMNP-TV-Z]{4}-[0-9A-HJKMNP-TV-Z]{4}-[0-9A-HJKMNP-TV-Z]{4}$/', $code );
			$this->assertTrue( CodeFormat::is_valid( $code ) );
		}
	}

	public function test_deterministic_generation(): void {
		$bytes = static fn( int $n ) => str_repeat( "\x01", $n );
		$this->assertSame( CodeFormat::generate( $bytes ), CodeFormat::generate( $bytes ) );
	}

	public function test_normalisation_forgives_typing(): void {
		$code  = CodeFormat::generate( static fn( int $n ) => implode( '', array_map( 'chr', range( 0, $n - 1 ) ) ) ); // contains 0 and 1
		$typed = strtolower( str_replace( array( '-', '0', '1' ), array( ' ', 'O', 'l' ), $code ) );
		$this->assertTrue( CodeFormat::is_valid( $typed ) );
		$this->assertSame( CodeFormat::normalize( $code ), CodeFormat::normalize( $typed ) );
	}

	public function test_single_typo_is_caught_by_checksum(): void {
		$code = CodeFormat::generate();
		$raw  = CodeFormat::normalize( $code );
		$pos  = 3;
		$swap = CodeFormat::ALPHABET[ ( strpos( CodeFormat::ALPHABET, $raw[ $pos ] ) + 1 ) % 32 ];
		$bad  = substr_replace( $raw, $swap, $pos, 1 );
		$this->assertFalse( CodeFormat::is_valid( $bad ) );
	}

	public function test_garbage_rejected(): void {
		foreach ( array( '', 'RB-', 'hello', 'RB-AAAA-AAAA-AAA', 'RB-UUUU-UUUU-UUUU' ) as $s ) {
			$this->assertFalse( CodeFormat::is_valid( $s ), $s );
		}
	}

	public function test_hash_is_keyed_and_normalised(): void {
		$code = CodeFormat::generate();
		$this->assertSame( CodeFormat::hash( $code, 'k' ), CodeFormat::hash( strtolower( $code ), 'k' ) );
		$this->assertNotSame( CodeFormat::hash( $code, 'k1' ), CodeFormat::hash( $code, 'k2' ) );
		$this->assertSame( 4, strlen( CodeFormat::last4( $code ) ) );
	}

	/* ---- Rate limiter ---- */

	public function test_bucket_allows_burst_then_blocks_then_refills(): void {
		$t       = 1000.0;
		$limiter = new RateLimiter( new MemoryStore(), 3, 1.0, static function () use ( &$t ) {
			return $t;
		} );
		$this->assertTrue( $limiter->attempt( 'ip' ) );
		$this->assertTrue( $limiter->attempt( 'ip' ) );
		$this->assertTrue( $limiter->attempt( 'ip' ) );
		$this->assertFalse( $limiter->attempt( 'ip' ) );
		$this->assertGreaterThanOrEqual( 1, $limiter->retry_after( 'ip' ) );
		$t += 1.0;
		$this->assertTrue( $limiter->attempt( 'ip' ) );
		$this->assertFalse( $limiter->attempt( 'ip' ) );
		$t += 100;
		$this->assertTrue( $limiter->attempt( 'ip' ) ); // capped at capacity, not 100 tokens
	}

	public function test_buckets_are_independent(): void {
		$limiter = new RateLimiter( new MemoryStore(), 1, 0.001, static fn() => 5.0 );
		$this->assertTrue( $limiter->attempt( 'a' ) );
		$this->assertFalse( $limiter->attempt( 'a' ) );
		$this->assertTrue( $limiter->attempt( 'b' ) );
	}

	/* ---- Address rules ---- */

	public function test_po_box_variants_detected(): void {
		foreach ( array( 'PO Box 12', 'P.O. Box #12', 'p o box 7', 'POB 4', 'Post Office Box 88', 'Box 12', '123 Main St, PO Box 5' ) as $line ) {
			$this->assertTrue( AddressRules::is_po_box( $line ), $line );
		}
	}

	public function test_real_streets_not_flagged(): void {
		foreach ( array( '12 Boxwood Dr', '400 Pobox Lane', '9 Box Elder Ct', '55 Post Office Rd', 'Apt 4B' ) as $line ) {
			$this->assertFalse( AddressRules::is_po_box( $line ), $line );
		}
	}

	public function test_zip(): void {
		$this->assertTrue( AddressRules::is_us_zip( '48843' ) );
		$this->assertTrue( AddressRules::is_us_zip( '48843-1234' ) );
		$this->assertFalse( AddressRules::is_us_zip( '4884' ) );
		$this->assertFalse( AddressRules::is_us_zip( 'K1A 0B1' ) );
	}
}
