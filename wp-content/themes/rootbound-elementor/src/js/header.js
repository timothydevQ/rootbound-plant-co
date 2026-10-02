/* Header: mobile navigation drawer and search panel. */

export function initHeader() {
  const nav = document.querySelector('[data-rb-nav]');
  const navToggle = document.querySelector('[data-rb-nav-toggle]');
  const navClose = document.querySelector('[data-rb-nav-close]');
  const overlay = document.querySelector('[data-rb-nav-overlay]');
  const search = document.querySelector('[data-rb-search]');
  const searchToggle = document.querySelector('[data-rb-search-toggle]');

  const setNav = (open) => {
    if (!nav || !navToggle) return;
    nav.classList.toggle('is-open', open);
    navToggle.setAttribute('aria-expanded', String(open));
    document.body.classList.toggle('rb-nav-open', open);
    if (overlay) overlay.hidden = !open;
    if (open) {
      const first = nav.querySelector('a, button');
      if (first) first.focus();
    } else {
      navToggle.focus({ preventScroll: true });
    }
  };

  navToggle?.addEventListener('click', () => setNav(!nav.classList.contains('is-open')));
  navClose?.addEventListener('click', () => setNav(false));
  overlay?.addEventListener('click', () => setNav(false));

  const setSearch = (open) => {
    if (!search || !searchToggle) return;
    search.hidden = !open;
    searchToggle.setAttribute('aria-expanded', String(open));
    if (open) search.querySelector('input[type="search"]')?.focus();
  };
  searchToggle?.addEventListener('click', () => setSearch(search.hidden));

  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    if (nav?.classList.contains('is-open')) setNav(false);
    if (search && !search.hidden) {
      setSearch(false);
      searchToggle?.focus();
    }
  });

  // Close the drawer if the viewport grows past the mobile breakpoint while it is open.
  window.matchMedia('(min-width: 1000px)').addEventListener('change', (mq) => {
    if (mq.matches && nav?.classList.contains('is-open')) setNav(false);
  });
}
