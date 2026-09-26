# Architecture

```
Visitor ─▶ Cloudflare ──────────────────────────────────────────────────────────────┐
           │ WAF · rate limits · Turnstile                                            │
           │ geo-hint Worker: <body data-rb-region="TX">  (HTMLRewriter, ~1 ms)       │
           │ edge cache: anonymous HTML 4h · ship-window API 5m · Plant Finder API 10m│
           ▼ MISS / bypass (cart, checkout, account, session cookies)                │
     GoDaddy cPanel (Apache/LiteSpeed, PHP 8.3, OPcache)                              │
           │                                                                          │
     WordPress ─ WooCommerce (HPOS) ─ Elementor ─ rootbound-core ─ Action Scheduler   │
           │                                   │          │                           │
        MariaDB  (wp_* + rb_giftcards,         │          ├─ restock email batches     │
                  rb_giftcard_tx, rb_restock)  │          ├─ care-tip emails          │
        Redis (object cache, when available)   │          └─ Cloudflare purge ────────┘
```

## The core idea: cache everything, personalise at the edges

A plant shop's most valuable message changes by the minute and by location: *"Order in 1h 42m to ship today, arrives Thu–Fri in Texas. Heat protection included."* Rendering that in PHP would make every page uncacheable. Instead:

1. **HTML is identical for everyone**, so Cloudflare caches it.
2. **The Worker** adds the visitor's state to `<body>` as the cached page streams out. It uses Cloudflare's own geolocation and costs no origin request.
3. **Theme JS** asks `GET /wp-json/rootbound/v1/ship-window?state=TX`. That response is itself edge-cached for 5 minutes per state and carries an **absolute** cutoff timestamp, so the countdown stays correct even when served from cache.

The origin sees roughly 50 ship-window requests every 5 minutes (one per state), whatever the traffic.
