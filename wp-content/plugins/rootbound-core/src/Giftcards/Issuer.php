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
		return 'yes' === get_post_meta( $p->get_parent_id() ?: $p->get_id(), '_rb_is_giftcard', true );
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
