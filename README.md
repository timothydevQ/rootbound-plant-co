# Rootbound Plant Co.

A WooCommerce + Elementor store for a fictional online plant shop. Live plants are an awkward thing to sell online: they freeze, cook, die over weekends in carrier depots, and some can't legally cross state lines. This project solves those problems in code.

| Skill area | Where it lives |
|---|---|
| **Front-end development** | Child theme with design tokens, pot-size swatches synced to WooCommerce's variation engine, a live cache-safe ship-window countdown, Plant Finder quiz UI, esbuild + hashed assets |
| **Back-end development** | `rootbound-core` plugin: typed PHP 8.1, 3 custom DB tables via `dbDelta`, 3 REST endpoints, Action Scheduler jobs, WP-CLI commands, 51 unit tests |
| **WordPress / WooCommerce / Elementor** | Custom shipping method, product data tab, order meta, emails, HPOS-compatible; 3 custom Elementor widgets; provisioning entirely through WP-CLI |
| **GoDaddy, Cloudflare, hosting** | Terraform: DNS, TLS, cache rules, WAF, rate limits, a **Cloudflare Worker** (edge geolocation), **Turnstile**; GoDaddy cPanel deploys through **WP-CLI SSH aliases** with backup and rollback; Apache `.htaccess` tested locally in Docker |
| **Security** | Token-bucket rate limiting (login, gift codes, APIs), Turnstile + honeypot, hashed gift card codes, CSP, origin lockdown, user-enumeration blocking |
| **Performance** | Edge-cached HTML *with* personalisation (Worker + cacheable APIs), targeted purges, WebP generation, LCP preload, asset trimming, bundle budgets in CI |
| **E-commerce UX / conversion** | Plant Finder quiz, "shop by need" chips, care badges, Mix & Match bundle tiers with nudges, back-in-stock capture, delivery-date transparency |
| **Product pages, journeys, checkout** | Care guide tab, happy-plant guarantee, gift orders (note + no-price slip), PO-box/ZIP validation, climate notices, post-purchase care-tip emails |
| **Payments, shipping, plugins** | **Gift card system** (sell → issue → email → redeem → ledger → reverse), Stripe/PayPal config, a **live-plant shipping method** (box packing, distance zones, heat/cool packs, Mon–Wed ship windows, state restrictions), Composer-pinned plugins |

## Quick start

```bash
cp .env.example .env        # set ADMIN_PASSWORD
make up                     # composer install + docker compose up (Apache, MariaDB, Redis, Mailpit)
make assets                 # build theme CSS/JS
make provision              # WordPress, WooCommerce, shipping, plants, gift card, Plant Finder page
open http://localhost:8090  # store · /wp-admin · Mailpit on :8026
```

```bash
make test                                            # PHPUnit
make wp ARGS="rootbound ship-window --state=TX"      # when would a Texas order ship and arrive?
make wp ARGS="rootbound quote --state=MN --pots=4,4,6,10 --month=1"
make wp ARGS="rootbound giftcard create --amount=25"
make wp ARGS="rootbound audit"
bash tests/smoke/storefront.sh http://localhost:8090
```

## Layout

```
docker-compose.yml              Apache/PHP 8.3 (mirrors GoDaddy cPanel), MariaDB, Redis, Mailpit, WP-CLI
wp-cli.yml                      @local / @staging / @production aliases → `wp @production rootbound audit`
scripts/                        provision, shipping zones, catalog (care profiles, variants, restricted citrus, gift card)
wp-content/plugins/rootbound-core/src/
  Shipping/   ShipWindow*, ClimateGuard*, ZoneDistance*, PlantBoxing*, StateRestrictions*,
              LivePlantsMethod, ShippingHooks, ShipWindowController (REST)
  Giftcards/  CodeFormat*, Ledger, Issuer, Redemption
  Catalog/    CareProfile*, PlantFinder*, CareAdmin, PlantFinderController (REST)
  Conversion/ BundleDiscount*, BundleHooks, BackInStock (REST), CareReminders, Analytics
  Checkout/   AddressRules*, CheckoutRules, GiftOptions
  Security/   RateLimiter*, Hardening, Turnstile      Performance/ Optimizer
  Integrations/CloudflarePurge   Admin/Dashboard   Cli/Commands   Support/Installer, Settings
                                                           (* = pure PHP, unit-tested)
wp-content/themes/rootbound-elementor/   tokens, swatches, care tab, ship bar, Elementor widgets
infra/cloudflare/               Terraform + workers/geo-hint.js
infra/godaddy/                  deploy.sh, backup.sh, .htaccess, wp-config additions, ssh config
tests/Unit, tests/smoke         PHPUnit + end-to-end storefront checks
.github/workflows/              CI (lint, phpcs, tests, budgets, terraform, e2e) · deploy + nightly encrypted backup
docs/                           architecture · shipping & payments · UX & conversion · operations · Elementor
```

## Docs

- [Architecture](docs/architecture.md)
- [Shipping & payments](docs/shipping-and-payments.md)
- [UX & conversion](docs/ux-conversion.md)
- [Operations: GoDaddy, Cloudflare, security, performance, plugins](docs/operations.md)
- [Elementor](docs/elementor.md)

## Honest notes

- **Climate bands, distance zones and the citrus restriction list are illustrative.** The logic is real and tested, but the data is deliberately simple and editable. Before taking real orders, verify agricultural shipping rules with USDA APHIS and the destination states, and replace the state-centroid zones with your carrier's ZIP3 zone chart (`rootbound_zone` filter).
- Composer uses `*` for WPackagist packages; `composer.lock` pins the exact versions on the first install.
- Fonts (Fraunces, Inter) are optional. Drop the `.woff2` files into `assets/fonts/` (both are SIL OFL).
