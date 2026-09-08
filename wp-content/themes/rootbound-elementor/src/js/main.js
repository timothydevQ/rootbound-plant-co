/* Rootbound theme entry. */
import { initSwatches } from './swatches.js';
import { initShipWindow } from './ship-window.js';

const ready = (fn) => (document.readyState !== 'loading' ? fn() : document.addEventListener('DOMContentLoaded', fn));

ready(() => {
  initSwatches();
  initShipWindow(window.RootboundTheme || {});
});
