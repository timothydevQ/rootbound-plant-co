<?php
/**
 * Sells gift cards: recipient fields on the product page, carried through cart → order,
 * and cards issued + emailed once the order is paid. Idempotent per order line.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Giftcards;

use Rootbound\Core\Support\Settings;

defined( 'ABSPATH' ) || exit;
