<?php
/**
 * Decides seasonal protection for live plants by destination state and month (pure, unit tested).
 *
 *   cold risk → heat pack in the box (fee per box)
 *   heat risk → insulated liner (fee per box)
 *   extreme cold (deep winter, coldest states) → hold the shipment until the customer opts in
 *
 * Bands are a deliberately coarse, editable approximation of US climate — the point is a
 * deterministic, testable rule the business can tune (filter `rootbound_climate_band`).
 *
 * @package Rootbound\Core
 */
