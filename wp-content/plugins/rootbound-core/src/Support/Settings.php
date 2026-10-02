<?php
/**
 * Typed access to the `rootbound_core` option.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Support;

use Rootbound\Core\Shipping\ShipWindow;

defined( 'ABSPATH' ) || exit;

final class Settings {

	public const OPTION = 'rootbound_core';

	private ?array $cache = null;

	/** @return array<string,mixed> */
	public static function defaults(): array {
		return array(
			'ship_days'             => array( 1, 2, 3 ),
			'ship_cutoff_hour'      => 12,
			'max_transit_days'      => 3,
			'holidays'              => array(),
			'bundle_category'       => 'bundle-eligible',
			'bundle_tiers'          => array(
				3 => 10,
				5 => 15,
			),
			'care_reminder_days'    => 10,
			'giftcard_expiry_years' => 5,
			'origin_state'          => 'MI',
		);
	}

	/** @return array<string,mixed> */
	public function all(): array {
		if ( null === $this->cache ) {
			$stored      = get_option( self::OPTION, array() );
			$this->cache = array_merge( self::defaults(), is_array( $stored ) ? $stored : array() );
		}
		return $this->cache;
	}

	public function get( string $key ): mixed {
		return $this->all()[ $key ] ?? null;
	}

	public function ship_window(): ShipWindow {
		return new ShipWindow(
			array_map( 'intval', (array) $this->get( 'ship_days' ) ),
			(int) $this->get( 'ship_cutoff_hour' ),
			array_map( 'strval', (array) $this->get( 'holidays' ) )
		);
	}

	public function now(): \DateTimeImmutable {
		return new \DateTimeImmutable( 'now', wp_timezone() );
	}
}
