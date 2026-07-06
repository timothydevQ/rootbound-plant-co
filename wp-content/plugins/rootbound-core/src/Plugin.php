<?php
/**
 * Composition root.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core;

use Rootbound\Core\Admin\Dashboard;
use Rootbound\Core\Catalog\CareAdmin;
use Rootbound\Core\Catalog\PlantFinderController;
use Rootbound\Core\Checkout\CheckoutRules;
use Rootbound\Core\Checkout\GiftOptions;
use Rootbound\Core\Cli\Commands;
use Rootbound\Core\Conversion\Analytics;
use Rootbound\Core\Conversion\BackInStock;
use Rootbound\Core\Conversion\BundleHooks;
use Rootbound\Core\Conversion\CareReminders;
use Rootbound\Core\Giftcards\Issuer;
use Rootbound\Core\Giftcards\Ledger;
use Rootbound\Core\Giftcards\Redemption;
use Rootbound\Core\Integrations\CloudflarePurge;
use Rootbound\Core\Performance\Optimizer;
use Rootbound\Core\Security\Hardening;
use Rootbound\Core\Shipping\LivePlantsMethod;
use Rootbound\Core\Shipping\ShippingHooks;
use Rootbound\Core\Shipping\ShipWindowController;
use Rootbound\Core\Support\Installer;
use Rootbound\Core\Support\Settings;

defined( 'ABSPATH' ) || exit;

final class Plugin {
