# Shipping & payments

## Live-plant shipping

A plant has to survive the trip. The `Live plant delivery` method combines five rules, each in its own tested class.

| Rule | Class | What it does |
|---|---|---|
| Ship windows | `ShipWindow` | Ships only Mon–Wed (configurable). Orders after the noon cutoff roll to the next ship day. Holidays are skipped. **A ship day is only allowed if the slowest transit still arrives by Friday**, so no plant spends a weekend in a depot. |
| Distance zones | `ZoneDistance` | Great-circle distance between state centroids, banded into zones 1–8. Zones 7–8 are upgraded to priority service, so transit is never more than 4 business days. |
| Box packing | `PlantBoxing` | 4" pots use 1 slot and 6" pots use 2, with 4 slots per small box. 8" pots get a medium box and 10"+ trees a large box. Price = boxes × (base + per-zone step). |
| Climate protection | `ClimateGuard` | State climate band × month gives a heat pack (cold), an insulated liner (heat), or a **winter hold** in the coldest states in Dec–Feb. A hold needs the customer's explicit opt-in or local pickup. |
| State restrictions | `StateRestrictions` | Per-product "cannot ship to" list (e.g. citrus). Shown in the cart and blocks checkout with a plain-English reason. |

The rate label answers the question customers actually have: **"Live plant delivery — ships Tue Dec 8, arrives Dec 10–11"**.

The chosen rate's logistics (ship date, boxes, protection, priority) are copied onto the order, shown in a "Greenhouse" panel in wp-admin, and summarised on the dashboard widget by ship day.

```bash
wp rootbound ship-window --state=MN --at="2027-01-12 10:00"   # winter hold
wp rootbound quote --state=TX --pots=4,4,6 --month=7          # liner fees in July
```

**Before launch:** climate bands, centroid zones and the citrus list are simplified examples. Swap in your carrier's ZIP3 zone chart via the `rootbound_zone` filter, and verify agricultural restrictions with USDA APHIS and the destination states.

## Payments

| Method | Notes |
|---|---|
| Stripe (official plugin) | Cards, Apple Pay and Google Pay. Sandbox keys come from `.env` at provisioning. |
| PayPal Payments | PayPal and Venmo. Connected through wp-admin OAuth onboarding. |
| **Rootbound gift cards** | Custom system, described below. Can cover all of an order or part of it. |

Live plants ship to the US only (`woocommerce_specific_ship_to_countries`). A WAF rule also challenges non-US checkout traffic, which cuts down card-testing.

## Gift card system

```
Buy:     product page → recipient email/name/message → cart line (one line per recipient)
Issue:   order processing/completed → Ledger::issue() per unit → branded email with code
         → order note shows "ending 7KQ2" only (idempotent per line item)
Redeem:  checkout "Have a gift card?" → wc-ajax=rb_apply_giftcard
         (nonce · 5 tries then 1/min per IP · checksum check before any DB lookup)
         → card id in session → negative, non-taxable fee capped at amount still due
Capture: woocommerce_checkout_order_processed → atomic debit per card
         (UPDATE … SET balance = balance - x WHERE balance >= x)
         → if a card was spent elsewhere meanwhile: reverse partial debits, fail order, clear message
Reverse: order cancelled / failed / refunded → Ledger::reverse_order() (idempotent)
```

**Code design (`CodeFormat`):**

- Format is `RB-XXXX-XXXX-XXXX` in Crockford Base32, with no I/L/O/U, so codes can be read aloud.
- Input is forgiving: lowercase, spaces, and O→0 or I/L→1 typos are all accepted.
- The last character is a checksum, so typos are rejected without touching the database.
- About 55 bits of randomness.
- **Codes are stored as HMAC-SHA256 hashes** with a dedicated pepper, so a database leak doesn't leak spendable codes.

**Liability.** Unspent balances are a real liability on the books. The dashboard widget shows the total, and so does `wp rootbound giftcard liability`.

**Customer service.** Issue a goodwill card with `wp rootbound giftcard create --amount=15 --email=...`, and check a balance with `wp rootbound giftcard balance RB-....`.

**Never change `ROOTBOUND_GIFTCARD_PEPPER` after launch.** Every existing code would stop matching.
