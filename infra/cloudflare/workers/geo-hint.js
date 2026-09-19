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
