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

        if (!results.length) {
          out.innerHTML = '<p class="rb-finder__status">No in-stock plants match all of your answers. Try a different light level, or contact us for a recommendation.</p>';
        } else {
          out.innerHTML = '<h3>Recommended for you</h3><ul class="rb-finder__grid">' + results.map((r) => `
            <li class="rb-finder__card">
              <a href="${esc(r.url)}"><img src="${esc(r.image)}" alt="" loading="lazy" width="300" height="300"></a>
              <h4><a href="${esc(r.url)}">${esc(r.name)}</a></h4>
              <div class="rb-finder__price">${r.price_html}</div>
              <ul class="rb-finder__why">${r.reasons.map((x) => `<li>${esc(x)}</li>`).join('')}</ul>
              <a class="button" href="${esc(r.add_url)}">View plant</a>
            </li>`).join('') + '</ul>';
        }
        (window.dataLayer = window.dataLayer || []).push({
          event: 'plant_finder_complete',
          finder_light: data.get('light'),
          finder_pets: !!data.get('pets'),
          finder_results: results.length,
        });
        out.querySelector('h3')?.setAttribute('tabindex', '-1');
        out.querySelector('h3')?.focus();
      } catch (err) {
        out.innerHTML = `<p class="rb-finder__status is-error" role="alert">${esc(err.message)}</p>`;
      } finally {
        form.removeAttribute('aria-busy');
      }
    });
  });
})();
