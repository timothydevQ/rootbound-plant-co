# Rootbound Plant Co.

An online houseplant shop built on WordPress, WooCommerce and Elementor, with a custom plugin and child theme.

Rootbound is a fictional greenhouse in Howell, Michigan. Live plants are hard to sell online: they freeze in winter, cook in summer, die over a weekend in a carrier depot, and some cannot legally be shipped into certain states. The store handles all of this. It ships only Monday to Wednesday, adds heat or cool packs based on the destination's climate, holds orders during a cold snap, and blocks restricted plants at checkout.

![Browsing the store, choosing a pot size and adding a plant to the cart](docs/screenshots/demo.gif)

## Screenshots

| Home | Shop |
|---|---|
| ![Home page](docs/screenshots/home.jpg) | ![Shop page with category filters](docs/screenshots/shop.jpg) |

| Product | Cart |
|---|---|
| ![Product page with pot-size options](docs/screenshots/product.jpg) | ![Cart with live-plant delivery estimate](docs/screenshots/cart.jpg) |

| Plant Finder | Mobile |
|---|---|
| ![Plant Finder quiz](docs/screenshots/plant-finder.jpg) | <img src="docs/screenshots/mobile-home.jpg" alt="Home page on a phone" width="220"> <img src="docs/screenshots/mobile-product.jpg" alt="Product page on a phone" width="220"> |

## Features

**Shopping**
- Product catalog with real photography, pot-size options, care badges (easy care, pet-safe) and a care guide on every product page.
- Plant Finder: a short quiz that recommends plants based on light, experience, pets and travel.
- Live search with product suggestions as you type.
- Mix & match savings: 10% off 3 plants and 15% off 5 or more, with a reminder in the cart showing how close you are to the next tier.
- Back-in-stock alerts, gift orders with a note and a packing slip that hides prices, and plant care tips emailed after purchase.

**Shipping**
- A custom live-plant shipping method that packs orders by pot size, prices by distance and adds heat or cool packs when needed.
- An estimated ship date and delivery window shown on every page, which updates without breaking page caching.
- PO box and ZIP code checks, plus state restrictions (for example, citrus trees are not sold into some states).

**Payments and gift cards**
- Stripe and PayPal in test mode.
- A built-in gift card system covering purchase, delivery by email, redemption at checkout, a balance history and refunds.

**Security and performance**
- Login, gift card and API requests are rate limited. Forms are protected with Cloudflare Turnstile and a hidden spam trap. Security headers are set.
- Pages are cached at the Cloudflare edge, and theme assets are minified and fingerprinted. CI fails the build if the CSS or JS bundle grows past its size limit.

## Tech stack

| Area | Tools |
|---|---|
| Platform | WordPress, WooCommerce, Elementor, Hello Elementor child theme |
| Custom code | PHP 8.1+ plugin (`rootbound-core`) with REST endpoints, WP-CLI commands and background jobs |
| Front end | Vanilla JavaScript and CSS, bundled with esbuild, self-hosted variable fonts |
| Local environment | Docker Compose: Apache + PHP 8.3, MariaDB, Redis, Mailpit |
| Hosting | GoDaddy cPanel with SSH deploys, Cloudflare (DNS, cache, firewall, Workers) managed with Terraform |
| Quality | PHPUnit, WordPress Coding Standards, GitHub Actions, end-to-end smoke tests |

## Running it locally

### Requirements

- [Docker Desktop](https://www.docker.com/products/docker-desktop/)
- [Node.js](https://nodejs.org/) 20 or newer
- Git, plus `make` (built into macOS and Linux; on Windows, use Git Bash or WSL)

You do not need PHP or Composer installed. They run inside Docker in the steps below.

### 1. Get the code

```bash
git clone https://github.com/timothydevQ/rootbound-plant-co.git
cd rootbound-plant-co
cp .env.example .env
```

Open `.env` and set `ADMIN_PASSWORD` to a password you choose. If port 8090 is already taken on your machine, change `HTTP_PORT` and `SITE_URL` as well.

### 2. Install WordPress plugins

```bash
docker run --rm -v "$PWD:/app" -w /app composer:2 install --ignore-platform-reqs
```

This downloads WooCommerce, Elementor, the payment plugins and the development tools.

### 3. Start the containers

```bash
docker compose up -d --build
```

### 4. Build the theme's CSS and JavaScript

```bash
cd wp-content/themes/rootbound-elementor
npm ci
npm run build
cd ../../..
```

### 5. Set up the store

```bash
docker compose run --rm cli bash /scripts/provision.sh
```

This installs WordPress, configures WooCommerce and shipping, and adds the product catalog, photos, menus, pages and a sample gift card. It takes a few minutes the first time.

### 6. Open it

| What | Where |
|---|---|
| Store | http://localhost:8090 |
| Admin dashboard | http://localhost:8090/wp-admin (user `rootbound_admin` and the password from `.env`) |
| Outgoing email (Mailpit) | http://localhost:8026 |

To stop everything, run `docker compose down`. Your data is kept for the next `docker compose up -d`.

### With PHP and Composer installed

If you already have PHP 8.1+ and Composer, the Makefile shortens steps 2 to 5:

```bash
make up          # composer install and start the containers
make assets      # build the theme
make provision   # set up the store
```

### Useful commands

```bash
make test                                              # unit tests (51 tests)
make wp ARGS="rootbound ship-window --state=TX"        # when would an order to Texas ship and arrive?
make wp ARGS="rootbound quote --state=MN --pots=4,4,6,10 --month=1"   # shipping quote for a January order
make wp ARGS="rootbound giftcard create --amount=25"   # issue a gift card
make wp ARGS="rootbound audit"                         # configuration health check
bash tests/smoke/storefront.sh http://localhost:8090   # end-to-end checks against the running store
```

## Project structure

```
wp-content/plugins/rootbound-core/   Custom plugin: shipping, gift cards, catalog, checkout, security
wp-content/themes/rootbound-elementor/   Child theme: templates, styles, scripts, Elementor widgets
scripts/                             Store setup: WooCommerce settings, shipping zones, catalog
docker/, docker-compose.yml          Local environment
infra/cloudflare/                    Terraform for DNS, caching, firewall and the edge Worker
infra/godaddy/                       Deploy, backup and server configuration
tests/                               PHPUnit tests and end-to-end smoke tests
docs/                                Design notes and operating guides
```

## Documentation

- [Architecture](docs/architecture.md)
- [Shipping and payments](docs/shipping-and-payments.md)
- [UX and conversion](docs/ux-conversion.md)
- [Operations: hosting, Cloudflare, security and performance](docs/operations.md)
- [Elementor](docs/elementor.md)

## Notes

- Rootbound Plant Co. is a fictional business. Product photos are from [Pexels](https://www.pexels.com) (see [credits](scripts/catalog/images/CREDITS.md)), and Stripe and PayPal run in test mode.
- The climate bands, shipping zones and restricted-plant list are simplified examples. Before taking real orders, check agricultural shipping rules with USDA APHIS and the destination states, and replace the zones with your carrier's zone chart.
- Fonts (Bricolage Grotesque and Instrument Sans) are self-hosted under the SIL Open Font License.
