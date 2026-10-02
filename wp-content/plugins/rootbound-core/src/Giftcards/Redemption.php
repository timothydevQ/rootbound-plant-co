<?php
/**
 * Redeeming gift cards at checkout.
 *
 *  1. Customer enters a code → wc-ajax=rb_apply_giftcard (nonce + per-IP rate limit to stop guessing).
 *  2. Applied card IDs live in the WooCommerce session; each appears as a negative, non-taxable fee
 *     capped at what's left to pay — so one card can cover part of an order and a payment method the rest.
 *  3. When the order is placed, balances are debited atomically. If a card was spent elsewhere in the
 *     meantime, checkout stops with a clear message instead of giving away free plants.
 *  4. Cancelled/failed/fully refunded orders put the money back on the card (idempotent).
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Giftcards;

use Rootbound\Core\Security\Hardening;
use Rootbound\Core\Security\RateLimiter;
use Rootbound\Core\Security\TransientStore;

defined( 'ABSPATH' ) || exit;

final class Redemption {

	private const SESSION = 'rb_giftcards';

	public function __construct( private Ledger $ledger ) {}

	public function register(): void {
		add_action( 'woocommerce_review_order_before_payment', array( $this, 'field' ), 8 );
		add_action( 'wc_ajax_rb_apply_giftcard', array( $this, 'ajax_apply' ) );
		add_action( 'wc_ajax_rb_remove_giftcard', array( $this, 'ajax_remove' ) );
		add_action( 'woocommerce_cart_calculate_fees', array( $this, 'apply_fees' ), 99 );
		add_action( 'woocommerce_checkout_create_order_fee_item', array( $this, 'tag_fee' ), 10, 3 );
		add_action( 'woocommerce_checkout_order_processed', array( $this, 'debit' ), 5, 3 );
		foreach ( array( 'cancelled', 'failed', 'refunded' ) as $status ) {
			add_action( "woocommerce_order_status_{$status}", array( $this, 'reverse' ) );
		}
		add_action( 'wp_enqueue_scripts', array( $this, 'assets' ) );
	}

	/** @return array<int,string> card_id => last4 */
	private function applied(): array {
		return WC()->session ? (array) WC()->session->get( self::SESSION, array() ) : array();
	}

	public function assets(): void {
		if ( ! is_checkout() || is_order_received_page() ) {
			return;
		}
		wp_enqueue_script(
			'rootbound-checkout',
			ROOTBOUND_URL . 'assets/js/checkout.js',
			array( 'jquery', 'wc-checkout' ),
			ROOTBOUND_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_localize_script(
			'rootbound-checkout',
			'RootboundCheckout',
			array(
				'apply'  => \WC_AJAX::get_endpoint( 'rb_apply_giftcard' ),
				'remove' => \WC_AJAX::get_endpoint( 'rb_remove_giftcard' ),
				'nonce'  => wp_create_nonce( 'rb_giftcard' ),
			)
		);
		wp_enqueue_style( 'rootbound', ROOTBOUND_URL . 'assets/css/rootbound.css', array(), ROOTBOUND_VERSION );
	}

	public function field(): void {
		?>
		<details class="rb-giftcard" <?php echo $this->applied() ? 'open' : ''; ?>>
			<summary><?php esc_html_e( 'Have a gift card?', 'rootbound-core' ); ?></summary>
			<div class="rb-giftcard__row">
				<label for="rb_gc_code" class="screen-reader-text"><?php esc_html_e( 'Gift card code', 'rootbound-core' ); ?></label>
				<input id="rb_gc_code" type="text" placeholder="RB-XXXX-XXXX-XXXX" autocomplete="off" autocapitalize="characters" spellcheck="false">
				<button type="button" class="button" data-rb-gc-apply><?php esc_html_e( 'Apply', 'rootbound-core' ); ?></button>
			</div>
			<?php foreach ( $this->applied() as $id => $last4 ) : ?>
				<p class="rb-giftcard__applied"><?php echo esc_html( sprintf( /* translators: %s: last 4 */ __( 'Gift card ending %s applied', 'rootbound-core' ), $last4 ) ); ?>
					<button type="button" class="rb-link" data-rb-gc-remove="<?php echo esc_attr( (string) $id ); ?>"><?php esc_html_e( 'Remove', 'rootbound-core' ); ?></button></p>
			<?php endforeach; ?>
			<p class="rb-giftcard__msg" role="status"></p>
		</details>
		<?php
	}

	public function ajax_apply(): void {
		check_ajax_referer( 'rb_giftcard', 'nonce' );
		$limiter = new RateLimiter( new TransientStore(), 5, 1 / 60 ); // 5 tries, then 1/minute
		if ( ! $limiter->attempt( 'gc|' . Hardening::client_ip() ) ) {
			wp_send_json_error( array( 'message' => __( 'Too many attempts. Please wait a minute and try again.', 'rootbound-core' ) ), 429 );
		}
		$code = sanitize_text_field( wp_unslash( $_POST['code'] ?? '' ) );
		if ( ! CodeFormat::is_valid( $code ) ) {
			wp_send_json_error( array( 'message' => __( 'That code isn\'t in the right format. Please check it and try again.', 'rootbound-core' ) ) );
		}
		$card = $this->ledger->find( $code );
		if ( ! $card || (float) $card['balance'] <= 0 ) {
			wp_send_json_error( array( 'message' => __( 'This gift card is used up, expired, or not recognised.', 'rootbound-core' ) ) );
		}
		$applied                      = $this->applied();
		$applied[ (int) $card['id'] ] = (string) $card['last4'];
		WC()->session->set( self::SESSION, $applied );
		wp_send_json_success(
			array(
				/* translators: %s: balance */
				'message' => sprintf( __( 'Gift card applied. Remaining balance: %s', 'rootbound-core' ), wp_strip_all_tags( wc_price( (float) $card['balance'] ) ) ),
			)
		);
	}

	public function ajax_remove(): void {
		check_ajax_referer( 'rb_giftcard', 'nonce' );
		$applied = $this->applied();
		unset( $applied[ absint( $_POST['id'] ?? 0 ) ] );
		WC()->session->set( self::SESSION, $applied );
		wp_send_json_success();
	}

	private function card_balance( int $id ): float {
		global $wpdb;
		return (float) $wpdb->get_var( $wpdb->prepare( "SELECT balance FROM {$wpdb->prefix}rb_giftcards WHERE id = %d AND status = 'active' AND (expires_at IS NULL OR expires_at > UTC_TIMESTAMP())", $id ) );
	}

	public function apply_fees( \WC_Cart $cart ): void {
		$applied = $this->applied();
		if ( ! $applied ) {
			return;
		}
		$other_fees = 0.0;
		foreach ( $cart->fees_api()->get_fees() as $fee ) {
			$other_fees += (float) $fee->amount + (float) ( $fee->tax ?? 0 );
		}
		$due = (float) $cart->get_subtotal() + (float) $cart->get_subtotal_tax()
			- (float) $cart->get_discount_total() - (float) $cart->get_discount_tax()
			+ (float) $cart->get_shipping_total() + (float) $cart->get_shipping_tax()
			+ $other_fees;

		foreach ( $applied as $id => $last4 ) {
			$use = min( $this->card_balance( (int) $id ), max( 0.0, $due ) );
			if ( $use <= 0 ) {
				continue;
			}
			$cart->fees_api()->add_fee(
				array(
					'id'      => 'rb-gc-' . $id,
					/* translators: %s: last 4 */
					'name'    => sprintf( __( 'Gift card ••%s', 'rootbound-core' ), $last4 ),
					'amount'  => -round( $use, 2 ),
					'taxable' => false,
				)
			);
			$due -= $use;
		}
	}

	public function tag_fee( \WC_Order_Item_Fee $item, string $fee_key, object $fee ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed -- hook signature
		if ( str_starts_with( (string) ( $fee->id ?? '' ), 'rb-gc-' ) ) {
			$item->add_meta_data( '_rb_gc_card', (int) substr( $fee->id, 6 ), true );
		}
	}

	/**
	 * @param int                 $order_id
	 * @param array<string,mixed> $posted
	 * @param \WC_Order           $order
	 * @throws \Exception Stops checkout if a card can no longer cover its share.
	 */
	public function debit( $order_id, $posted, $order ): void {
		$debited = array();
		foreach ( $order->get_fees() as $fee ) {
			$card = (int) $fee->get_meta( '_rb_gc_card' );
			if ( ! $card ) {
				continue;
			}
			if ( ! $this->ledger->debit( $card, abs( (float) $fee->get_total() ), (int) $order_id ) ) {
				if ( $debited ) {
					$this->ledger->reverse_order( (int) $order_id );
				}
				WC()->session->set( self::SESSION, array() );
				$order->update_status( 'failed', 'Gift card balance changed during checkout.' );
				throw new \Exception( esc_html__( 'A gift card on this order was just used elsewhere. We removed it — please review your total and try again.', 'rootbound-core' ) );
			}
			$debited[] = $card;
		}
		if ( $debited ) {
			$order->add_order_note( sprintf( 'Gift card(s) debited: #%s', implode( ', #', $debited ) ) );
			WC()->session->set( self::SESSION, array() );
		}
	}

	public function reverse( int $order_id ): void {
		$restored = $this->ledger->reverse_order( $order_id );
		if ( $restored > 0 ) {
			wc_get_order( $order_id )?->add_order_note( sprintf( 'Restored %s to gift card(s).', wp_strip_all_tags( wc_price( $restored ) ) ) );
		}
	}
}
