<?php
/**
 * "Mix & match" tiered bundle discount (pure, unit tested).
 * e.g. tiers {3: 10, 5: 15} → 3+ eligible plants save 10%, 5+ save 15%.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Conversion;

final class BundleDiscount {
