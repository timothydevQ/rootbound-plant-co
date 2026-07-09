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
