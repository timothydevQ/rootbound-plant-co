/**
 * Pot-size swatches ↔ native WooCommerce variation <select>.
 * The select stays the source of truth (WooCommerce's variation JS listens to it), so price,
 * stock and image updates keep working; swatches just reflect and drive it.
 */
export function initSwatches() {
  document.querySelectorAll('.rb-swatches').forEach((group) => {
    const select = group.nextElementSibling?.querySelector('select');
    if (!select) return;
    const buttons = [...group.querySelectorAll('.rb-swatch')];
