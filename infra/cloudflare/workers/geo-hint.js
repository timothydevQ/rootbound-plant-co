/**
 * Cloudflare Worker: geo hint for cached HTML.
 *
 * Adds data-rb-region="TX" / data-rb-country="US" to <body> using Cloudflare's own geolocation
 * (request.cf). The page itself still comes from the edge cache — the Worker streams it through
 * HTMLRewriter, so personalisation costs ~1ms and the cache hit rate is untouched.
 * Theme JS reads the attribute to show the right ship date and climate note.
 *
 * Only US region codes are passed through; anything else is omitted.
 */
export default {
  async fetch(request, env) {
    const response = await fetch(request);
    const type = response.headers.get('content-type') || '';
    if (!type.includes('text/html')) return response;

    const cf = request.cf || {};
    const country = typeof cf.country === 'string' ? cf.country : '';
    const region = country === 'US' && /^[A-Z]{2}$/.test(cf.regionCode || '') ? cf.regionCode : '';

    const rewritten = new HTMLRewriter()
      .on('body', {
        element(el) {
          if (region) el.setAttribute('data-rb-region', region);
          if (country) el.setAttribute('data-rb-country', country);
        },
      })
      .transform(response);

    // The body differs per region now, so browsers must not reuse it across locations.
    const headers = new Headers(rewritten.headers);
    headers.set('Vary', [headers.get('Vary'), 'CF-IPCountry'].filter(Boolean).join(', '));
    headers.set('X-RB-Geo', region || country || 'none');
    return new Response(rewritten.body, { status: rewritten.status, statusText: rewritten.statusText, headers });
  },
};
