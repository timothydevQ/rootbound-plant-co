/**
 * Live ship-window message ("Order in 1h 42m to ship today", "Ships Tuesday, arrives Thu–Fri").
 *
 * The page HTML is the same for everyone (edge-cacheable). The visitor's state comes from:
 *   1. their saved WooCommerce address (logged-in / returning customers), else
 *   2. <body data-rb-region="TX"> injected at the edge by the Cloudflare geo-hint Worker.
 * The API response is itself edge-cached per state for 5 minutes and carries an absolute
 * cutoff timestamp, so the countdown stays correct even when served from cache.
 */
export function initShipWindow({ shipWindow, userState }) {
  const targets = document.querySelectorAll('[data-rb-shipbar]');
  if (!targets.length || !shipWindow) return;
