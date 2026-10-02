<?php
/**
 * Gift card storage + money movement. Every balance change is an atomic conditional UPDATE
 * plus an append-only ledger row, so two simultaneous checkouts can't double-spend a card.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Giftcards;

defined( 'ABSPATH' ) || exit;

final class Ledger {

	private function cards(): string {
		global $wpdb;
		return $wpdb->prefix . 'rb_giftcards';
	}

	private function tx(): string {
		global $wpdb;
		return $wpdb->prefix . 'rb_giftcard_tx';
	}

	private function pepper(): string {
		// Dedicated secret: rotating WordPress auth salts must never invalidate customers' cards.
		return defined( 'ROOTBOUND_GIFTCARD_PEPPER' ) ? (string) ROOTBOUND_GIFTCARD_PEPPER : wp_salt( 'rootbound_giftcard' );
	}

	/**
	 * Creates a card and returns the plaintext code — the only time it exists outside the customer's inbox.
	 *
	 * @return array{id:int,code:string}
	 */
	public function issue( float $amount, string $currency, ?int $order_id, ?string $email, ?\DateTimeImmutable $expires ): array {
		global $wpdb;
		if ( $amount <= 0 ) {
			throw new \InvalidArgumentException( 'Gift card amount must be positive.' );
		}
		for ( $attempt = 0; $attempt < 5; $attempt++ ) {
			$code = CodeFormat::generate();
			$ok   = $wpdb->insert(
				$this->cards(),
				array(
					'code_hash'       => CodeFormat::hash( $code, $this->pepper() ),
					'last4'           => CodeFormat::last4( $code ),
					'initial_amount'  => $amount,
					'balance'         => $amount,
					'currency'        => $currency,
					'order_id'        => $order_id,
					'recipient_email' => $email,
					'created_at'      => current_time( 'mysql', true ),
					'expires_at'      => $expires ? $expires->setTimezone( new \DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' ) : null,
				),
				array( '%s', '%s', '%f', '%f', '%s', '%d', '%s', '%s', '%s' )
			);
			if ( $ok ) {
				$id = (int) $wpdb->insert_id;
				$this->log( $id, $order_id, $amount, 'issue', 'Issued' );
				return array(
					'id'   => $id,
					'code' => $code,
				);
			}
			// Unique-key collision on code_hash (astronomically unlikely) → try a new code.
		}
		throw new \RuntimeException( 'Could not issue gift card.' );
	}

	/** @return array<string,mixed>|null Active, unexpired card or null. */
	public function find( string $code ): ?array {
		global $wpdb;
		if ( ! CodeFormat::is_valid( $code ) ) {
			return null;
		}
		$row = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$this->cards()} WHERE code_hash = %s AND status = 'active'", CodeFormat::hash( $code, $this->pepper() ) ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);
		if ( ! $row || ( $row['expires_at'] && strtotime( $row['expires_at'] . ' UTC' ) < time() ) ) {
			return null;
		}
		return $row;
	}

	/** Atomically debits; false if the balance changed underneath us. */
	public function debit( int $card_id, float $amount, int $order_id ): bool {
		global $wpdb;
		$amount = round( $amount, 2 );
		$rows   = $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$this->cards()} SET balance = balance - %f WHERE id = %d AND status = 'active' AND balance >= %f", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$amount,
				$card_id,
				$amount
			)
		);
		if ( 1 !== $rows ) {
			return false;
		}
		$this->log( $card_id, $order_id, -$amount, 'debit', 'Order #' . $order_id );
		return true;
	}

	/** Restores everything an order took from cards (cancel/fail/full refund). Idempotent. */
	public function reverse_order( int $order_id ): float {
		global $wpdb;
		$rows     = $wpdb->get_results(
			$wpdb->prepare( "SELECT card_id, SUM(amount) AS net FROM {$this->tx()} WHERE order_id = %d AND type IN ('debit','reversal') GROUP BY card_id", $order_id ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);
		$restored = 0.0;
		foreach ( $rows as $r ) {
			$net = round( - (float) $r['net'], 2 ); // debits are negative; positive net means still owed back
			if ( $net <= 0 ) {
				continue;
			}
			$wpdb->query( $wpdb->prepare( "UPDATE {$this->cards()} SET balance = balance + %f WHERE id = %d", $net, (int) $r['card_id'] ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$this->log( (int) $r['card_id'], $order_id, $net, 'reversal', 'Order #' . $order_id . ' reversed' );
			$restored += $net;
		}
		return $restored;
	}

	/** Outstanding liability (unspent balances) — an accounting number the owner needs. */
	public function liability(): float {
		global $wpdb;
		return (float) $wpdb->get_var( "SELECT COALESCE(SUM(balance),0) FROM {$this->cards()} WHERE status = 'active'" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	private function log( int $card_id, ?int $order_id, float $amount, string $type, string $note ): void {
		global $wpdb;
		$wpdb->insert(
			$this->tx(),
			array(
				'card_id'    => $card_id,
				'order_id'   => $order_id,
				'amount'     => round( $amount, 2 ),
				'type'       => $type,
				'note'       => $note,
				'created_at' => current_time( 'mysql', true ),
			),
			array( '%d', '%d', '%f', '%s', '%s', '%s' )
		);
	}
}
