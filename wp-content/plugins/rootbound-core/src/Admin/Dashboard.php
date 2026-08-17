<?php
/**
 * wp-admin dashboard widget: what ships next, gift-card liability, and which sold-out plants
 * customers are waiting for (restock demand = purchasing signal).
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Admin;

use Rootbound\Core\Conversion\BackInStock;
use Rootbound\Core\Giftcards\Ledger;

defined( 'ABSPATH' ) || exit;
