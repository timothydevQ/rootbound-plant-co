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

  const state = (userState || document.body.dataset.rbRegion || '').toUpperCase().slice(0, 2);
  const url = `${shipWindow}?state=${encodeURIComponent(state)}`;

  fetch(url, { headers: { Accept: 'application/json' } })
    .then((r) => (r.ok ? r.json() : Promise.reject(r.status)))
    .then((w) => {
      const render = () => {
        const left = w.cutoff_at ? w.cutoff_at * 1000 - Date.now() : 0;
        let text;
        if (left > 0) {
          const h = Math.floor(left / 3.6e6);
          const m = Math.floor((left % 3.6e6) / 6e4);
          text = `Order in ${h ? `${h}h ` : ''}${m}m to ship today — arrives ${w.arrive_from}–${w.arrive_to}`;
        } else {
          text = `Ships ${w.ship_label} · arrives ${w.arrive_from}–${w.arrive_to}${w.state ? ` in ${w.state}` : ''}`;
        }
        targets.forEach((t) => {
          const el = t.querySelector('[data-rb-shipbar-text]');
          if (el) el.textContent = text;
          const climate = t.querySelector('[data-rb-shipbar-climate]');
          if (climate) climate.textContent = w.climate_note || '';
          t.classList.toggle('is-hold', !!w.hold);
        });
        return left > 0;
      };
      if (render()) {
        const timer = setInterval(() => render() || clearInterval(timer), 30000);
      }
    })
    .catch(() => {
      /* keep the static fallback text */
    });
}
