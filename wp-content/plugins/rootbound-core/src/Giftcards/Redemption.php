<?php
/**
 * Redeeming gift cards at checkout.
 *
 *  1. Customer enters a code → wc-ajax=rb_apply_giftcard (nonce + per-IP rate limit to stop guessing).
 *  2. Applied card IDs live in the WooCommerce session; each appears as a negative, non-taxable fee
 *     capped at what's left to pay — so one card can cover part of an order and a payment method the rest.
 *  3. When the order is placed, balances are debited atomically. If a card was spent elsewhere in the
 *     meantime, checkout stops with a clear message instead of giving away free plants.
 *  4. Cancelled/failed/fully refunded orders put the money back on the card (idempotent).
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Giftcards;

use Rootbound\Core\Security\Hardening;
use Rootbound\Core\Security\RateLimiter;
use Rootbound\Core\Security\TransientStore;

defined( 'ABSPATH' ) || exit;

final class Redemption {

	private const SESSION = 'rb_giftcards';
