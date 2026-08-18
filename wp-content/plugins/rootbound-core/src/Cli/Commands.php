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
