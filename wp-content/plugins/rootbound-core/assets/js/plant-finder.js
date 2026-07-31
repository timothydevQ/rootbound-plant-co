/* Plant Finder quiz → REST recommendations. Vanilla JS, progressive: the form works as plain HTML. */
(() => {
  const cfg = window.RootboundFinder;
  const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  document.querySelectorAll('[data-rb-finder]').forEach((form) => {
    const out = form.querySelector('.rb-finder__results');

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const data = new FormData(form);
      if (!data.get('light') || !data.get('experience')) {
        out.innerHTML = '<p class="rb-finder__status is-error" role="alert">Please choose a light level and an experience level.</p>';
        return;
      }
      const params = new URLSearchParams({
        light: data.get('light'),
        experience: data.get('experience'),
        pets: data.get('pets') ? '1' : '0',
        away: data.get('away') ? '1' : '0',
      });
      form.setAttribute('aria-busy', 'true');
      out.innerHTML = '<p class="rb-finder__status">Loading recommendations…</p>';

      try {
        const res = await fetch(`${cfg.endpoint}?${params}`, { headers: { Accept: 'application/json' } });
        if (res.status === 429) throw new Error('Too many requests. Please wait a moment and try again.');
        if (!res.ok) throw new Error("We couldn't load recommendations. Please try again.");
        const { results } = await res.json();
