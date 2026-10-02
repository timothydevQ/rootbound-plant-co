<?php
/**
 * Sells gift cards: recipient fields on the product page, carried through cart → order,
 * and cards issued + emailed once the order is paid. Idempotent per order line.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Giftcards;

use Rootbound\Core\Support\Settings;

defined( 'ABSPATH' ) || exit;

final class Issuer {

	public function __construct( private Ledger $ledger, private Settings $settings ) {}

	public function register(): void {
		add_action( 'woocommerce_before_add_to_cart_button', array( $this, 'fields' ) );
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'validate' ), 10, 2 );
		add_filter( 'woocommerce_add_cart_item_data', array( $this, 'cart_data' ), 10, 2 );
		add_filter( 'woocommerce_get_item_data', array( $this, 'display' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'line_meta' ), 10, 3 );
		add_action( 'woocommerce_order_status_processing', array( $this, 'issue_for_order' ) );
		add_action( 'woocommerce_order_status_completed', array( $this, 'issue_for_order' ) );
	}

	public static function is_giftcard( \WC_Product $p ): bool {
		return 'yes' === get_post_meta( $p->get_parent_id() ? $p->get_parent_id() : $p->get_id(), '_rb_is_giftcard', true );
	}

	public function fields(): void {
		global $product;
		if ( ! $product instanceof \WC_Product || ! self::is_giftcard( $product ) ) {
			return;
		}
		?>
		<div class="rb-giftcard-fields">
			<p class="form-row"><label for="rb_gc_email"><?php esc_html_e( 'Recipient email', 'rootbound-core' ); ?> <abbr class="required" title="required">*</abbr></label>
				<input type="email" id="rb_gc_email" name="rb_gc_email" required autocomplete="off"></p>
			<p class="form-row"><label for="rb_gc_name"><?php esc_html_e( 'Recipient name', 'rootbound-core' ); ?></label>
				<input type="text" id="rb_gc_name" name="rb_gc_name" maxlength="60"></p>
			<p class="form-row"><label for="rb_gc_message"><?php esc_html_e( 'Message (optional)', 'rootbound-core' ); ?></label>
				<textarea id="rb_gc_message" name="rb_gc_message" maxlength="240" rows="3"></textarea></p>
		</div>
		<?php
	}

	public function validate( bool $passed, int $product_id ): bool {
		$product = wc_get_product( $product_id );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- add-to-cart form; data is sanitised below.
		if ( $product && self::is_giftcard( $product ) && ! is_email( sanitize_email( wp_unslash( $_POST['rb_gc_email'] ?? '' ) ) ) ) {
			wc_add_notice( __( 'Please enter a valid recipient email for the gift card.', 'rootbound-core' ), 'error' );
			return false;
		}
		return $passed;
	}

	/** @param array<string,mixed> $data */
	public function cart_data( array $data, int $product_id ): array {
		$product = wc_get_product( $product_id );
		if ( $product && self::is_giftcard( $product ) ) {
			// phpcs:disable WordPress.Security.NonceVerification.Missing
			$data['rb_gc'] = array(
				'email'   => sanitize_email( wp_unslash( $_POST['rb_gc_email'] ?? '' ) ),
				'name'    => sanitize_text_field( wp_unslash( $_POST['rb_gc_name'] ?? '' ) ),
				'message' => sanitize_textarea_field( wp_unslash( $_POST['rb_gc_message'] ?? '' ) ),
			);
			// phpcs:enable
			$data['unique_key'] = wp_generate_uuid4(); // separate cart lines per recipient
		}
		return $data;
	}

	/** @param array<int,array<string,string>> $display */
	public function display( array $display, array $item ): array {
		if ( ! empty( $item['rb_gc']['email'] ) ) {
			$display[] = array(
				'name'  => __( 'To', 'rootbound-core' ),
				'value' => esc_html( trim( $item['rb_gc']['name'] . ' <' . $item['rb_gc']['email'] . '>' ) ),
			);
		}
		return $display;
	}

	public function line_meta( \WC_Order_Item_Product $item, string $key, array $values ): void {
		if ( ! empty( $values['rb_gc'] ) ) {
			$item->add_meta_data( 'Recipient', $values['rb_gc']['email'], true );
			$item->add_meta_data( '_rb_gc', $values['rb_gc'], true );
		}
	}

	public function issue_for_order( int $order_id ): void {
		$order = wc_get_order( $order_id );
		if ( ! $order || ! $order->is_paid() ) {
			return;
		}
		$years   = max( 1, (int) $this->settings->get( 'giftcard_expiry_years' ) );
		$expires = ( new \DateTimeImmutable( 'now', wp_timezone() ) )->modify( "+{$years} years" );

		foreach ( $order->get_items() as $item ) {
			/** @var \WC_Order_Item_Product $item */
			$meta = $item->get_meta( '_rb_gc' );
			if ( ! is_array( $meta ) || $item->get_meta( '_rb_gc_issued' ) ) {
				continue;
			}
			$unit  = round( (float) $item->get_total() / max( 1, $item->get_quantity() ), 2 );
			$last4 = array();
			$qty   = $item->get_quantity();
			for ( $i = 0; $i < $qty; $i++ ) {
				$card    = $this->ledger->issue( $unit, $order->get_currency(), $order_id, $meta['email'], $expires );
				$last4[] = CodeFormat::last4( $card['code'] );
				$this->email( $meta, $card['code'], $unit, $order, $expires );
			}
			$item->update_meta_data( '_rb_gc_issued', implode( ',', $last4 ) );
			$item->save();
			$order->add_order_note( sprintf( 'Issued %d gift card(s) to %s (ending %s).', count( $last4 ), $meta['email'], implode( ', ', $last4 ) ) );
		}
	}

	/** @param array{email:string,name:string,message:string} $meta */
	private function email( array $meta, string $code, float $amount, \WC_Order $order, \DateTimeImmutable $expires ): void {
		$mailer  = WC()->mailer();
		$from    = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
		$heading = sprintf( /* translators: %s: amount */ __( 'You\'ve received a %s Rootbound gift card', 'rootbound-core' ), wp_strip_all_tags( wc_price( $amount ) ) );
		$body    = '<p>' . esc_html( sprintf( /* translators: 1: recipient 2: sender */ __( 'Hi %1$s — %2$s sent you a Rootbound gift card.', 'rootbound-core' ), ! empty( $meta['name'] ) ? $meta['name'] : __( 'there', 'rootbound-core' ), $from ) ) . '</p>';
		if ( $meta['message'] ) {
			$body .= '<blockquote style="border-left:3px solid #4f7a5a;padding-left:12px;font-style:italic">' . nl2br( esc_html( $meta['message'] ) ) . '</blockquote>';
		}
		$body .= '<p style="font-size:22px;font-weight:bold;letter-spacing:2px;font-family:monospace">' . esc_html( $code ) . '</p>';
		$body .= '<p>' . esc_html( sprintf( /* translators: %s: date */ __( 'Enter it at checkout. Valid until %s.', 'rootbound-core' ), wp_date( 'F j, Y', $expires->getTimestamp() ) ) ) . '</p>';
		$body .= '<p><a href="' . esc_url(
			add_query_arg(
				array(
					'utm_source' => 'giftcard',
					'utm_medium' => 'email',
				),
				wc_get_page_permalink( 'shop' )
			)
		) . '">' . esc_html__( 'Start shopping →', 'rootbound-core' ) . '</a></p>';
		$mailer->send( $meta['email'], $heading, $mailer->wrap_message( $heading, $body ), array( 'Content-Type: text/html; charset=UTF-8' ) );
	}
}
