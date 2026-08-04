<?php
/**
 * Plant Finder quiz scoring (pure, unit tested).
 *
 * Hard filters: pet-safety when the shopper has pets, light the plant can't live in.
 * Soft scoring: light match, difficulty vs. experience, watering vs. how often they're home.
 * Every recommendation carries human reasons — "why this plant" converts better than a list.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Catalog;
