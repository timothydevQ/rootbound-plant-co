<?php
/**
 * Approximate carrier zone (1–8) from origin → destination state, using great-circle
 * distance between state centroids and USPS-style distance bands (pure, unit tested).
 *
 * Real carriers zone by ZIP3 pairs; state centroids get within a zone almost everywhere
 * and keep the table tiny. Swap in a ZIP3 chart via the `rootbound_zone` filter if needed.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Shipping;

final class ZoneDistance {
