<?php
/**
 * Agricultural shipping restrictions per product (pure, unit tested).
 * Some plants (e.g. citrus) can't legally ship into certain states; the list lives on each
 * product as `_rb_restricted_states` so it's maintained by staff, not code.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Shipping;

final class StateRestrictions {
