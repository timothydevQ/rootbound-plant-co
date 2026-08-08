<?php
/**
 * Back-in-stock alerts. Rare plants sell out; capturing demand turns "sold out" into a future sale.
 *
 *   POST /wp-json/rootbound/v1/restock  {product_id, email, turnstile_token, website (honeypot)}
 *
 * Abuse protection: Cloudflare Turnstile (when configured), honeypot field, per-IP rate limit,
 * one subscription per product+email. When stock returns, emails go out in batches of 50 via
 * Action Scheduler so a popular restock can't time out a request or trip the SMTP provider.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Conversion;

use Rootbound\Core\Security\Hardening;
use Rootbound\Core\Security\RateLimiter;
use Rootbound\Core\Security\TransientStore;
use Rootbound\Core\Security\Turnstile;

defined( 'ABSPATH' ) || exit;

final class BackInStock {

	public const HOOK  = 'rootbound_restock_notify';
	private const BATCH = 50;
