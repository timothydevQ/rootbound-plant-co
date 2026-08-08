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

	private function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'rb_restock';
	}

	public function register(): void {
		add_action( 'woocommerce_single_product_summary', array( $this, 'form' ), 31 );
		add_action( 'rest_api_init', array( $this, 'routes' ) );
		add_action( 'woocommerce_product_set_stock_status', array( $this, 'on_stock_status' ), 10, 2 );
		add_action( 'woocommerce_variation_set_stock_status', array( $this, 'on_stock_status' ), 10, 2 );
		add_action( self::HOOK, array( $this, 'send_batch' ) );
		add_action( 'template_redirect', array( $this, 'unsubscribe' ) );
	}
