<?php
/**
 * GA4 e-commerce + Rootbound-specific events pushed to dataLayer (consumed by GTM).
 *
 * Standard: view_item, add_to_cart (JS), begin_checkout, purchase (deduplicated per order).
 * Custom:   plant_finder_complete, restock_signup, giftcard_applied — they explain *why* people buy.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Conversion;

defined( 'ABSPATH' ) || exit;

final class Analytics {

	/** @var list<array<string,mixed>> */
	private array $queue = array();

	public function register(): void {
		add_action( 'wp_head', static fn() => print "<script>window.dataLayer=window.dataLayer||[];</script>\n", 1 );
		add_action( 'woocommerce_after_single_product', array( $this, 'view_item' ) );
		add_action( 'woocommerce_before_checkout_form', array( $this, 'begin_checkout' ) );
		add_action( 'woocommerce_thankyou', array( $this, 'purchase' ) );
		add_action( 'wp_footer', array( $this, 'flush' ), 99 );
	}

	/** @return array<string,mixed> */
	private static function item( \WC_Product $p, int $qty = 1, ?float $price = null ): array {
		return array(
			'item_id'   => '' !== $p->get_sku() ? $p->get_sku() : (string) $p->get_id(),
			'item_name' => $p->get_name(),
			'price'     => round( $price ?? (float) wc_get_price_to_display( $p ), 2 ),
			'quantity'  => $qty,
		);
	}

	private function push( string $event, array $ecommerce ): void {
		$this->queue[] = array(
			'event'     => $event,
			'ecommerce' => array( 'currency' => get_woocommerce_currency() ) + $ecommerce,
		);
	}

	public function view_item(): void {
		global $product;
		if ( $product instanceof \WC_Product ) {
			$this->push(
				'view_item',
				array(
					'value' => (float) wc_get_price_to_display( $product ),
					'items' => array( self::item( $product ) ),
				)
			);
		}
	}

	public function begin_checkout(): void {
		$items = array();
		foreach ( WC()->cart->get_cart() as $l ) {
			$items[] = self::item( $l['data'], (int) $l['quantity'] );
		}
		$this->push(
			'begin_checkout',
			array(
				'value' => (float) WC()->cart->get_total( 'edit' ),
				'items' => $items,
			)
		);
	}

	public function purchase( int $order_id ): void {
		$order = wc_get_order( $order_id );
		if ( ! $order || $order->get_meta( '_rb_ga4_sent' ) ) {
			return;
		}
		$items = array();
		foreach ( $order->get_items() as $l ) {
			/** @var \WC_Order_Item_Product $l */
			if ( $l->get_product() ) {
				$items[] = self::item( $l->get_product(), (int) $l->get_quantity(), (float) $order->get_item_subtotal( $l, false, true ) );
			}
		}
		$this->push(
			'purchase',
			array(
				'transaction_id' => $order->get_order_number(),
				'value'          => (float) $order->get_total(),
				'shipping'       => (float) $order->get_shipping_total(),
				'tax'            => (float) $order->get_total_tax(),
				'items'          => $items,
				'is_gift'        => 'yes' === $order->get_meta( '_rb_is_gift' ),
			)
		);
		$order->update_meta_data( '_rb_ga4_sent', time() );
		$order->save();
	}

	public function flush(): void {
		if ( ! $this->queue ) {
			return;
		}
		echo '<script>';
		foreach ( $this->queue as $e ) {
			echo 'dataLayer.push({ecommerce:null});dataLayer.push(' . wp_json_encode( $e ) . ');';
		}
		echo "</script>\n";
	}
}
