<?php
/**
 * When can a live plant safely leave the greenhouse? (pure, unit tested)
 *
 * Plants ship only on configured weekdays (default Mon–Wed) and only if the slowest
 * transit still lands by Friday — a box that sits in a carrier depot over a weekend is
 * a dead plant. Orders after the cutoff hour roll to the next ship day; holidays are skipped.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Shipping;
