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

    const sync = () => {
      // WooCommerce disables options that have no stock for the current combination.
      const enabled = new Set([...select.options].filter((o) => !o.disabled && o.value).map((o) => o.value));
      buttons.forEach((b) => {
        b.setAttribute('aria-pressed', String(b.dataset.value === select.value));
        b.disabled = enabled.size > 0 && !enabled.has(b.dataset.value);
      });
    };

    buttons.forEach((b) =>
      b.addEventListener('click', () => {
        select.value = select.value === b.dataset.value ? '' : b.dataset.value; // click again to clear
        select.dispatchEvent(new Event('change', { bubbles: true }));
        window.jQuery?.(select).trigger('change');
        sync();
      })
    );

    select.addEventListener('change', sync);
    window.jQuery?.(select.form).on('woocommerce_update_variation_values reset_data', sync);
    sync();
  });
}
