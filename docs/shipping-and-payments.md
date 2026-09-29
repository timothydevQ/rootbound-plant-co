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
