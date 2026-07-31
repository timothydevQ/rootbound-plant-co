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
