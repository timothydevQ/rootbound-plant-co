<?php
/**
 * Plant Finder: REST endpoint + shortcode.
 *
 *   GET /wp-json/rootbound/v1/plant-finder?light=medium&pets=1&experience=beginner&away=0
 *
 * Results are cached per answer-set and catalog version (busts when any product is saved), sent
 * with `Cache-Control: public, s-maxage=600` so Cloudflare can serve repeat quiz answers from the
 * edge, and rate limited per IP.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Catalog;

use Rootbound\Core\Security\Hardening;
use Rootbound\Core\Security\RateLimiter;
use Rootbound\Core\Security\TransientStore;

defined( 'ABSPATH' ) || exit;

final class PlantFinderController {
