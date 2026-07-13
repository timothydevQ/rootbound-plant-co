<?php
/**
 * Packs plants into the shop's real box sizes and prices them by zone (pure, unit tested).
 *
 * Live plants ship upright in sized boxes, not by dimensional weight of a generic carton:
 *   small  box: up to 4 × 4" pots  (or 2 × 6")      — the pot "slots" model below
 *   medium box: 1 × 8" pot
 *   large  box: 1 × 10"+ pot (trees)
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Shipping;
