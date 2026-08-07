/* Back-in-stock signup (REST + optional Cloudflare Turnstile). */
(() => {
  const cfg = window.RootboundRestock;
  document.querySelectorAll('[data-rb-restock]').forEach((form) => {
    const msg = form.querySelector('.rb-restock__msg');
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const btn = form.querySelector('button');
      btn.disabled = true;
      const body = {
        product_id: Number(form.dataset.product),
        email: form.email.value.trim(),
        website: form.website.value, // honeypot
        turnstile_token: form.querySelector('[name="cf-turnstile-response"]')?.value || '',
      };
      try {
        const res = await fetch(cfg.endpoint, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) });
        const json = await res.json();
        msg.textContent = json.message || "Thanks. We'll email you when it's back in stock.";
        msg.classList.toggle('is-error', !res.ok);
        if (res.ok) {
          form.email.disabled = true;
          (window.dataLayer = window.dataLayer || []).push({ event: 'restock_signup', item_id: body.product_id });
        } else {
          btn.disabled = false;
          window.turnstile?.reset();
        }
      } catch {
        msg.textContent = 'Connection problem. Please try again.';
        msg.classList.add('is-error');
        btn.disabled = false;
      }
    });
  });
})();
