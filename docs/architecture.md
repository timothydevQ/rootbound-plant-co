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

## Pure core, thin adapters

All shipping, catalog, gift card, bundle, address and rate-limit logic sits in plain PHP classes with no WordPress calls (marked `*` in the README). They're unit-tested with fixed dates and an injected clock and random source. The WordPress classes only translate between hooks and that core.

## Data

| Table | Why custom |
|---|---|
| `rb_giftcards` | Money. Needs atomic `UPDATE … WHERE balance >= x` and a unique index on the code hash. Post meta can't give either. |
| `rb_giftcard_tx` | Append-only ledger, so every balance can be explained, and reversals are idempotent (`SUM` per order). |
| `rb_restock` | Unique `(product_id, email)` and an index on pending rows, for batching sends at scale. |

Schema changes are versioned (`ROOTBOUND_DB_VERSION`) and applied on load with `dbDelta`.

Plant care data lives in product meta (`_rb_care`). It's validated through the `CareProfile` value object everywhere it's read, so bad data degrades to "no profile" instead of a fatal error.

## Async work (Action Scheduler)

| Job | Trigger | Why async |
|---|---|---|
| `rootbound_restock_notify` | stock status → instock | A popular restock can mean thousands of emails. Sent in batches of 50, one per minute, and the job stops if the plant sells out again. |
| `rootbound_care_reminder` | order completed + N days | Scheduled in the future, and survives deploys. |
| `rootbound_cf_purge` | product save, stock change | Saving a product or decrementing stock at checkout never waits on Cloudflare. |

Production needs real cron (`DISABLE_WP_CRON` plus a cPanel cron job); `wp rootbound audit` checks for it.
