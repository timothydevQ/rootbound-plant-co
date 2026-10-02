/* Rootbound theme entry. Vanilla JS; jQuery is only touched for WooCommerce's own events. */
import { initSwatches } from './swatches.js';
import { initShipWindow } from './ship-window.js';
import { initHeader } from './header.js';
import { initLiveSearch } from './search.js';
import { initQuantitySteppers } from './quantity.js';
import { initStickyAddToCart } from './sticky-atc.js';

const ready = (fn) => (document.readyState !== 'loading' ? fn() : document.addEventListener('DOMContentLoaded', fn));

ready(() => {
  initHeader();
  initLiveSearch();
  initSwatches();
  initQuantitySteppers();
  initStickyAddToCart();
  initShipWindow(window.RootboundTheme || {});

  // Announce AJAX add-to-cart to screen readers (WooCommerce only updates visually), and
  // give the header cart a brief visual pulse.
  const live = document.createElement('div');
  live.className = 'screen-reader-text';
  live.setAttribute('aria-live', 'polite');
  document.body.appendChild(live);
  window.jQuery?.(document.body).on('added_to_cart', () => {
    live.textContent = 'Added to cart.';
    const cart = document.querySelector('.rb-cart-link');
    cart?.classList.remove('is-bumped');
    void cart?.offsetWidth; // restart the animation
    cart?.classList.add('is-bumped');
  });
});
