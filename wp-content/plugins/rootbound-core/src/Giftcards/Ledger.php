<?php
/**
 * Gift card storage + money movement. Every balance change is an atomic conditional UPDATE
 * plus an append-only ledger row, so two simultaneous checkouts can't double-spend a card.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Giftcards;

defined( 'ABSPATH' ) || exit;

final class Ledger {
