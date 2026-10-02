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

	public const HOOK   = 'rootbound_restock_notify';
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

	public function form(): void {
		global $product;
		if ( ! $product instanceof \WC_Product || $product->is_in_stock() ) {
			return;
		}
		wp_enqueue_script(
			'rootbound-restock',
			ROOTBOUND_URL . 'assets/js/back-in-stock.js',
			array(),
			ROOTBOUND_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_localize_script( 'rootbound-restock', 'RootboundRestock', array( 'endpoint' => esc_url_raw( rest_url( 'rootbound/v1/restock' ) ) ) );
		if ( Turnstile::configured() ) {
			wp_enqueue_script( 'cf-turnstile', 'https://challenges.cloudflare.com/turnstile/v0/api.js', array(), null, array( 'strategy' => 'defer' ) ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
		}
		?>
		<form class="rb-restock" data-rb-restock data-product="<?php echo esc_attr( (string) $product->get_id() ); ?>">
			<p class="rb-restock__title"><?php esc_html_e( 'Currently out of stock', 'rootbound-core' ); ?></p>
			<p class="rb-restock__hint"><?php esc_html_e( 'Leave your email and we\'ll let you know when it\'s available again.', 'rootbound-core' ); ?></p>
			<div class="rb-restock__row">
			<label for="rb_restock_email" class="screen-reader-text"><?php esc_html_e( 'Email address', 'rootbound-core' ); ?></label>
			<input id="rb_restock_email" type="email" name="email" required placeholder="<?php esc_attr_e( 'Email address', 'rootbound-core' ); ?>" autocomplete="email">
			<input type="text" name="website" tabindex="-1" autocomplete="off" class="rb-hp" aria-hidden="true">
			<button type="submit" class="button"><?php esc_html_e( 'Notify me', 'rootbound-core' ); ?></button>
			</div>
			<?php if ( Turnstile::configured() ) : ?>
				<div class="cf-turnstile" data-sitekey="<?php echo esc_attr( ROOTBOUND_TURNSTILE_SITE_KEY ); ?>" data-size="flexible"></div>
			<?php endif; ?>
			<p class="rb-restock__msg" role="status"></p>
		</form>
		<?php
	}

	public function routes(): void {
		register_rest_route(
			'rootbound/v1',
			'/restock',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => array( $this, 'subscribe' ),
				'args'                => array(
					'product_id' => array(
						'required' => true,
						'type'     => 'integer',
					),
					'email'      => array(
						'required' => true,
						'type'     => 'string',
						'format'   => 'email',
					),
				),
			)
		);
	}

	public function subscribe( \WP_REST_Request $req ): \WP_REST_Response {
		global $wpdb;
		$ok = new \WP_REST_Response( array( 'message' => __( 'You\'re on the list. We\'ll email you as soon as it\'s back.', 'rootbound-core' ) ) );

		if ( '' !== (string) $req->get_param( 'website' ) ) {
			return $ok; // honeypot: pretend success, store nothing
		}
		if ( ! ( new RateLimiter( new TransientStore(), 5, 1 / 120 ) )->attempt( 'restock|' . Hardening::client_ip() ) ) {
			return new \WP_REST_Response( array( 'message' => __( 'Too many requests. Please try again in a few minutes.', 'rootbound-core' ) ), 429 );
		}
		if ( Turnstile::configured() && ! Turnstile::verify( (string) $req->get_param( 'turnstile_token' ), Hardening::client_ip() ) ) {
			return new \WP_REST_Response( array( 'message' => __( 'Please complete the verification and try again.', 'rootbound-core' ) ), 400 );
		}

		$product = wc_get_product( (int) $req['product_id'] );
		$email   = sanitize_email( (string) $req['email'] );
		if ( ! $product || ! is_email( $email ) ) {
			return new \WP_REST_Response( array( 'message' => __( 'Please check your email address.', 'rootbound-core' ) ), 400 );
		}

		$wpdb->query(
			$wpdb->prepare(
				"INSERT IGNORE INTO {$this->table()} (product_id, email, token, created_at) VALUES (%d, %s, %s, %s)", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$product->get_id(),
				strtolower( $email ),
				bin2hex( random_bytes( 16 ) ),
				current_time( 'mysql', true )
			)
		);
		do_action( 'rootbound_restock_signup', $product, $email );
		return $ok;
	}

	public function on_stock_status( int $product_id, string $status ): void {
		if ( 'instock' === $status && function_exists( 'as_enqueue_async_action' ) ) {
			as_enqueue_async_action( self::HOOK, array( 'product_id' => $product_id ), 'rootbound' );
		}
	}

	public function send_batch( int $product_id ): void {
		global $wpdb;
		$product = wc_get_product( $product_id );
		if ( ! $product || ! $product->is_in_stock() ) {
			return; // sold out again before we got to everyone; remaining subs stay pending
		}
		$subs = $wpdb->get_results(
			$wpdb->prepare( "SELECT id, email, token FROM {$this->table()} WHERE product_id = %d AND notified_at IS NULL ORDER BY id LIMIT %d", $product_id, self::BATCH ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);
		if ( ! $subs ) {
			return;
		}
		$mailer = WC()->mailer();
		/* translators: %s: product name */
		$subject = sprintf( __( '%s is back in stock', 'rootbound-core' ), $product->get_name() );
		foreach ( $subs as $s ) {
			$url  = add_query_arg(
				array(
					'utm_source'   => 'restock',
					'utm_medium'   => 'email',
					'utm_campaign' => $product->get_sku(),
				),
				$product->get_permalink()
			);
			$off  = add_query_arg( array( 'rb_unsub' => $s['token'] ), home_url( '/' ) );
			$body = '<p>' . esc_html__( 'Good news — the plant you asked about just came back. Restocks of this one tend to go quickly.', 'rootbound-core' ) . '</p>'
				. '<p><a href="' . esc_url( $url ) . '" style="font-weight:bold">' . esc_html( $product->get_name() ) . ' →</a></p>'
				. '<p style="font-size:12px;color:#777"><a href="' . esc_url( $off ) . '">' . esc_html__( 'Stop restock emails', 'rootbound-core' ) . '</a></p>';
			$mailer->send( $s['email'], $subject, $mailer->wrap_message( $subject, $body ), array( 'Content-Type: text/html; charset=UTF-8' ) );
			$wpdb->update( $this->table(), array( 'notified_at' => current_time( 'mysql', true ) ), array( 'id' => (int) $s['id'] ) );
		}
		if ( count( $subs ) === self::BATCH ) {
			as_schedule_single_action( time() + 60, self::HOOK, array( 'product_id' => $product_id ), 'rootbound' );
		}
	}

	public function unsubscribe(): void {
		if ( empty( $_GET['rb_unsub'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- token is the credential
			return;
		}
		global $wpdb;
		$wpdb->delete( $this->table(), array( 'token' => sanitize_key( wp_unslash( $_GET['rb_unsub'] ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		wc_add_notice( __( 'You won\'t get restock emails for that plant anymore.', 'rootbound-core' ) );
		wp_safe_redirect( remove_query_arg( 'rb_unsub' ) );
		exit;
	}

	/** @return list<array{product_id:int,waiting:int}> Demand report (dashboard + CLI). */
	public static function demand( int $limit = 10 ): array {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT product_id, COUNT(*) AS waiting FROM {$wpdb->prefix}rb_restock WHERE notified_at IS NULL GROUP BY product_id ORDER BY waiting DESC LIMIT %d", $limit ), ARRAY_A );
		return array_map(
			static fn( $r ) => array(
				'product_id' => (int) $r['product_id'],
				'waiting'    => (int) $r['waiting'],
			),
			(array) $rows
		);
	}
}
