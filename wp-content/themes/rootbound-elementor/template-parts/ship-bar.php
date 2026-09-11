<?php
/**
 * Site-wide ship-window bar. Static fallback text (cache-safe) that JS upgrades to a live,
 * location-aware message.
 *
 * @package RootboundElementor
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="rb-shipbar" data-rb-shipbar role="region" aria-label="<?php esc_attr_e( 'Shipping schedule', 'rootbound-elementor' ); ?>">
	<span data-rb-shipbar-text><?php esc_html_e( 'We ship Monday–Wednesday so your plants never spend a weekend in a warehouse.', 'rootbound-elementor' ); ?></span>
</div>
