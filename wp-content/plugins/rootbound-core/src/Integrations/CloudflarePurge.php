<?php
/**
 * Edge-cache invalidation: when a plant's price, stock or content changes, purge exactly the
 * pages that show it (product, its categories, shop, home, Plant Finder API) — asynchronously,
 * batched per request, so saving a product or decrementing stock at checkout never waits on Cloudflare.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Integrations;

defined( 'ABSPATH' ) || exit;

final class CloudflarePurge {

	public const HOOK = 'rootbound_cf_purge';

	/** @var array<string,true> */
	private array $urls = array();

	public static function configured(): bool {
		return defined( 'ROOTBOUND_CF_ZONE_ID' ) && ROOTBOUND_CF_ZONE_ID && defined( 'ROOTBOUND_CF_API_TOKEN' ) && ROOTBOUND_CF_API_TOKEN;
	}
