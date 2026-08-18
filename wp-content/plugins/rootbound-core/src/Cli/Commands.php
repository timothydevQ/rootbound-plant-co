<?php
/**
 * WP-CLI: wp rootbound <ship-window|quote|giftcard|restock|audit|purge>
 *
 * Works against any environment through the aliases in wp-cli.yml, e.g. `wp @production rootbound audit`.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Cli;

use Rootbound\Core\Conversion\BackInStock;
use Rootbound\Core\Giftcards\CodeFormat;
use Rootbound\Core\Giftcards\Ledger;
use Rootbound\Core\Integrations\CloudflarePurge;
use Rootbound\Core\Shipping\ClimateGuard;
use Rootbound\Core\Shipping\PlantBoxing;
use Rootbound\Core\Shipping\ZoneDistance;
use Rootbound\Core\Support\Settings;

defined( 'ABSPATH' ) || exit;

final class Commands {

	public function __construct( private Settings $settings, private Ledger $ledger ) {}

	/**
	 * Show when an order placed now (or at --at) ships and arrives.
	 *
	 * ## OPTIONS
	 * [--state=<state>]
	 * : Destination state. Default: MI
	 *
	 * [--at=<datetime>]
	 * : Pretend "now", e.g. "2026-12-04 15:00".
	 *
	 * ## EXAMPLES
	 *     wp rootbound ship-window --state=TX --at="2026-07-09 13:00"
