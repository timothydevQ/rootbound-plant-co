<?php
/**
 * GA4 e-commerce + Rootbound-specific events pushed to dataLayer (consumed by GTM).
 *
 * Standard: view_item, add_to_cart (JS), begin_checkout, purchase (deduplicated per order).
 * Custom:   plant_finder_complete, restock_signup, giftcard_applied — they explain *why* people buy.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Conversion;

defined( 'ABSPATH' ) || exit;
