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
