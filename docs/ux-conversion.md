# UX & conversion

People buying plants online worry about three things: **"Will it survive my home?"**, **"Will it survive shipping?"** and **"Is it safe for my cat?"** Every feature below answers one of them.

## Customer journey

| Stage | Worry | What the store does |
|---|---|---|
| Discover | "I don't know plant names." | **Plant Finder** quiz (light, experience, pets, travel) recommends plants with reasons ("Fine if you travel — water every few weeks"). Shop-by-need chips: *Safe for pets*, *Mix & match deals*, *Statement trees*. |
| Browse | "Which of these can I keep alive?" | Care badges on cards (*Pet-safe*, *Easy care*, *Low light OK*). Portrait 4:5 photos show the whole plant without layout shift. |
| Evaluate | "What does it need? What size is it?" | **Care guide is the first tab**: light, water, humidity, difficulty, pet safety, and pot size in plain language. Pot-size **swatches** instead of a dropdown. A 30-day happy-plant guarantee. |
| Out of stock | "I wanted that one." | **Back-in-stock** signup (Turnstile + honeypot). Demand is shown on the dashboard so the buyer knows what to reorder. |
| Cart | "Is shipping going to be a lot?" | Mix & Match nudge ("Add 1 more plant to save 10%"). Free delivery over $99. |
| Checkout | "Will it arrive alive? When?" | Rate label shows the **ship and arrival dates**. Climate protection is explained ("A heat pack keeps roots above freezing"). Restricted plants are blocked *before* payment with a clear reason. The phone number is explained (carrier use only). |
| Gift | "It's for someone else." | Gift note on a card, no prices on the packing slip, and digital gift cards with a personal message. |
| After purchase | "It's drooping!" | Opt-in care-tips email about 10 days after delivery, personalised per plant, with "reply with a photo". This prevents refunds and builds repeat buyers. |

## Revenue levers

| Lever | Default | Measure |
|---|---|---|
| Mix & Match tiers | 3 plants → 10% off, 5 → 15% off | Units per order, margin per order |
| Free-delivery threshold | $99 | Share of orders that land just above the threshold |
| Gift cards | $25 / $50 / $100 | New-customer acquisition from redemptions, breakage |
| Back-in-stock | Always on | Signup → purchase rate per restock |
| Plant Finder | `/plant-finder/` | `plant_finder_complete` → `add_to_cart` within the session |

## Analytics events (dataLayer → GTM → GA4)

- **Standard e-commerce events:** `view_item`, `begin_checkout`, `purchase` (with `is_gift`, deduplicated per order).
- **Custom events:**
  - `plant_finder_complete` (light, pets, result count)
  - `restock_signup`
  - `giftcard_applied`

## Honesty rules

- No fake scarcity, countdowns that reset, or "23 people are looking at this".
- The ship-window countdown is real. It's computed from the actual cutoff, and the bar falls back to a static schedule if the API fails.
- Pet-safe means listed as non-toxic by the ASPCA. Staff are reminded of this on the product edit screen.
- The care-tips checkbox is **unticked by default**, because consent is opt-in.

## Accessibility

- Swatches are real `<button aria-pressed>` elements, and the native `<select>` stays in the DOM for assistive tech and WooCommerce's own logic.
- Quiz results are announced through `aria-live`, and focus moves to the results heading.
- Touch targets are at least 44px.
- Form inputs use 16px text, so iOS doesn't zoom.
- Reduced-motion preferences are respected.
- The clay accent is used for emphasis only, never to carry meaning on its own.
