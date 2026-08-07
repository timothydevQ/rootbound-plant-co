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
