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
