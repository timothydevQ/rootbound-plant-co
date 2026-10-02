# Elementor

## Global styles

Map these in Site Settings so Elementor sections and WooCommerce pages match.

| Global colour | Value | Token |
|---|---|---|
| Primary | `#a8481f` (terracotta) | `--rootbound-clay` |
| Secondary | `#2f4a2c` (moss) | `--rootbound-leaf` |
| Text | `#1b1f16` | `--rootbound-ink` |
| Accent | `#e9eedf` (lichen) | `--rootbound-leaf-soft` |

Fonts: **Bricolage Grotesque** (headings) and **Instrument Sans** (body), both self-hosted. Google Fonts are disabled in the theme.

## Widgets (category "Rootbound")

| Widget | Use it on | Notes |
|---|---|---|
| **Plant Finder Quiz** | Home, landing pages, 404 page | Wraps `[rootbound_plant_finder]`. Results come from the edge-cacheable REST API. Heading, intro and chip colour are editable. |
| **Plant Care Badges** | Single Product template | Pet-safe, easy-care and low-light badges, plus optional light and water facts. Shows a preview in the editor. |
| **Ship Window Countdown** | Product template, campaign pages | A cache-safe placeholder that the theme JS fills live ("Order in 1h 42m to ship today"). Has fallback text you can edit. |

## Templates (Theme Builder)

| Template | Condition | Layout |
|---|---|---|
| Header | Entire site | Logo · menu · search · `[rootbound_cart_link]` |
| Single product | All products | Gallery · title · **Care Badges** · price · add to cart (swatches come from the theme) · **Ship Window** · tabs (Care guide first) · related |
| Archive | Shop and categories | Shop-by-need chips come from the theme hook; Archive Products widget with 4 columns |
| Landing: "Pet-safe plants" | /pet-safe-plants | Hero · **Plant Finder** · products widget filtered to the pet-safe category · guarantee |

Without Elementor Pro, the theme hooks still produce a complete product page, catalog and checkout.

## Rules

1. Never type a price, stock level or ship date into a text widget. Use the widgets, which read live data.
2. Use containers (flexbox), with no more than 2 nesting levels. Keep it under about 60 elements per page.
3. Check mobile first. Most plant shoppers browse on phones.
4. Export templates to `/elementor-templates` (JSON) so layouts are version-controlled.
