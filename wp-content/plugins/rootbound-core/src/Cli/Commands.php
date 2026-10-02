<?php
/**
 * WP-CLI: wp rootbound <ship-window|quote|giftcard|restock|audit|purge>
 *
 * Works against any environment through the aliases in wp-cli.yml, e.g. `wp @production rootbound audit`.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Cli;

use Rootbound\Core\Conversion\BackInStock;
use Rootbound\Core\Giftcards\CodeFormat;
use Rootbound\Core\Giftcards\Ledger;
use Rootbound\Core\Integrations\CloudflarePurge;
use Rootbound\Core\Shipping\ClimateGuard;
use Rootbound\Core\Shipping\PlantBoxing;
use Rootbound\Core\Shipping\ZoneDistance;
use Rootbound\Core\Support\Settings;

defined( 'ABSPATH' ) || exit;

final class Commands {

	public function __construct( private Settings $settings, private Ledger $ledger ) {}

	/**
	 * Show when an order placed now (or at --at) ships and arrives.
	 *
	 * ## OPTIONS
	 * [--state=<state>]
	 * : Destination state. Default: MI
	 *
	 * [--at=<datetime>]
	 * : Pretend "now", e.g. "2026-12-04 15:00".
	 *
	 * ## EXAMPLES
	 *     wp rootbound ship-window --state=TX --at="2026-07-09 13:00"
	 *
	 * @subcommand ship-window
	 */
	public function ship_window( array $args, array $assoc ): void {
		$state         = strtoupper( $assoc['state'] ?? 'MI' );
		$now           = isset( $assoc['at'] ) ? new \DateTimeImmutable( $assoc['at'], wp_timezone() ) : $this->settings->now();
		$zone          = ZoneDistance::zone( (string) $this->settings->get( 'origin_state' ), $state );
		[ $min, $max ] = ZoneDistance::transit_days( $zone );
		$w             = $this->settings->ship_window()->delivery_window( $now, $min, $max );
		$c             = ( new ClimateGuard() )->assess( $state, (int) $now->format( 'n' ) );
		\WP_CLI\Utils\format_items(
			'table',
			array(
				array(
					'state'      => $state,
					'zone'       => $zone . ( ZoneDistance::is_priority( $zone ) ? ' (priority)' : '' ),
					'ships'      => $w['ship']->format( 'D Y-m-d' ),
					'arrives'    => $w['from']->format( 'D M j' ) . ' – ' . $w['to']->format( 'D M j' ),
					'protection' => $c['protection'] ?? 'none',
					'hold'       => $c['hold'] ? 'yes' : 'no',
				),
			),
			array( 'state', 'zone', 'ships', 'arrives', 'protection', 'hold' )
		);
	}

	/**
	 * Quote shipping for pot sizes.
	 *
	 * ## OPTIONS
	 * --state=<state>
	 * : Destination state.
	 *
	 * --pots=<list>
	 * : Comma-separated pot sizes in inches, e.g. 4,4,6,10
	 *
	 * [--month=<n>]
	 * : Month for climate protection (default: this month).
	 */
	public function quote( array $args, array $assoc ): void {
		$items = array();
		foreach ( array_count_values( array_map( 'intval', explode( ',', $assoc['pots'] ) ) ) as $pot => $qty ) {
			$items[] = array(
				'pot_inches' => $pot,
				'qty'        => $qty,
			);
		}
		$boxing = new PlantBoxing();
		$boxes  = $boxing->boxes( $items );
		$zone   = ZoneDistance::zone( (string) $this->settings->get( 'origin_state' ), $assoc['state'] );
		$c      = ( new ClimateGuard() )->assess( $assoc['state'], (int) ( $assoc['month'] ?? wp_date( 'n' ) ) );
		\WP_CLI::log( sprintf( 'Boxes: %s | zone %d | protection: %s', wp_json_encode( $boxes ), $zone, $c['protection'] ?? 'none' ) );
		\WP_CLI::success( '$' . number_format( $boxing->price( $boxes, $zone, $c['fee_per_box'] ), 2 ) );
	}

	/**
	 * Gift card admin.
	 *
	 * ## OPTIONS
	 * <action>
	 * : create | balance | liability
	 *
	 * [<code>]
	 * : Code for `balance`.
	 *
	 * [--amount=<amount>]
	 * : Amount for `create`.
	 *
	 * [--email=<email>]
	 * : Recipient for `create` (customer-service goodwill cards).
	 *
	 * ## EXAMPLES
	 *     wp rootbound giftcard create --amount=25 --email=customer@example.com
	 *     wp rootbound giftcard balance RB-1234-ABCD-5678
	 */
	public function giftcard( array $args, array $assoc ): void {
		switch ( $args[0] ?? '' ) {
			case 'create':
				$card = $this->ledger->issue( (float) ( $assoc['amount'] ?? 0 ), get_woocommerce_currency(), null, $assoc['email'] ?? null, ( new \DateTimeImmutable() )->modify( '+5 years' ) );
				\WP_CLI::success( "Card #{$card['id']}: {$card['code']}  (shown once — it's stored hashed)" );
				break;
			case 'balance':
				$code = (string) ( $args[1] ?? '' );
				if ( ! CodeFormat::is_valid( $code ) ) {
					\WP_CLI::error( 'Invalid code format/checksum.' );
				}
				$row = $this->ledger->find( $code );
				$row ? \WP_CLI::log( sprintf( 'Card ending %s: %s %s of %s (expires %s)', $row['last4'], $row['balance'], $row['currency'], $row['initial_amount'], $row['expires_at'] ?? 'never' ) ) : \WP_CLI::error( 'Not found, used up or expired.' );
				break;
			case 'liability':
				\WP_CLI::log( 'Outstanding gift card balances: ' . number_format( $this->ledger->liability(), 2 ) );
				break;
			default:
				\WP_CLI::error( 'Use: create | balance | liability' );
		}
	}

	/**
	 * Restock demand, or manually trigger notifications.
	 *
	 * ## OPTIONS
	 * [--notify=<product_id>]
	 * : Send pending back-in-stock emails for a product now.
	 */
	public function restock( array $args, array $assoc ): void {
		if ( isset( $assoc['notify'] ) ) {
			( new BackInStock() )->send_batch( (int) $assoc['notify'] );
			\WP_CLI::success( 'Batch sent.' );
			return;
		}
		$rows = array_map(
			static fn( $r ) => array(
				'product' => get_the_title( $r['product_id'] ),
				'waiting' => $r['waiting'],
			),
			BackInStock::demand( 20 )
		);
		\WP_CLI\Utils\format_items( 'table', $rows, array( 'product', 'waiting' ) );
	}

	/**
	 * Security / performance / ops audit. Non-zero exit on failures (use in CI and after deploys).
	 */
	public function audit( array $args, array $assoc ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- WP-CLI command signature
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		$prod  = 'production' === wp_get_environment_type();
		$rows  = array();
		$check = static function ( string $name, bool $ok, string $detail = '', bool $critical = true ) use ( &$rows ): void {
			$rows[] = array(
				'check'  => $name,
				'status' => $ok ? 'ok' : ( $critical ? 'FAIL' : 'warn' ),
				'detail' => $detail,
			);
		};
		$check( 'HTTPS home URL', str_starts_with( home_url(), 'https://' ), home_url(), $prod );
		$check( 'WP_DEBUG off', ! ( $prod && WP_DEBUG ) );
		$check( 'File editing disabled', defined( 'DISALLOW_FILE_EDIT' ) && DISALLOW_FILE_EDIT );
		$check( 'Plugin installs disabled (prod)', ! $prod || ( defined( 'DISALLOW_FILE_MODS' ) && DISALLOW_FILE_MODS ), '', $prod );
		$check( 'No "admin" user', ! username_exists( 'admin' ), '', false );
		$check( 'Two-factor plugin active', is_plugin_active( 'two-factor/two-factor.php' ), '', false );
		$check( 'Object cache', wp_using_ext_object_cache(), 'Redis', false );
		$check( 'HPOS', 'yes' === get_option( 'woocommerce_custom_orders_table_enabled' ), '', false );
		$check( 'Cloudflare purge configured', CloudflarePurge::configured(), '', false );
		$check( 'Behind Cloudflare flag', defined( 'ROOTBOUND_BEHIND_CLOUDFLARE' ), 'needed for real client IPs', false );
		$check( 'Gift card pepper constant', defined( 'ROOTBOUND_GIFTCARD_PEPPER' ), 'falls back to a DB-stored salt', false );
		$check( 'Real cron (DISABLE_WP_CRON)', defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON, 'Action Scheduler needs reliable cron', false );
		$ship = $this->settings->ship_window()->next_ship_date( $this->settings->now() );
		$check( 'Next ship date', true, $ship->format( 'D Y-m-d' ) );

		\WP_CLI\Utils\format_items( 'table', $rows, array( 'check', 'status', 'detail' ) );
		$fails = count( array_filter( $rows, static fn( $r ) => 'FAIL' === $r['status'] ) );
		$fails ? \WP_CLI::error( "{$fails} critical check(s) failed." ) : \WP_CLI::success( 'Audit passed.' );
	}

	/**
	 * Purge Cloudflare (everything, or given URLs).
	 *
	 * [<url>...]
	 * : URLs; omit to purge everything.
	 */
	public function purge( array $args ): void {
		if ( ! CloudflarePurge::configured() ) {
			\WP_CLI::error( 'Cloudflare not configured.' );
		}
		CloudflarePurge::purge( $args ? $args : null );
		\WP_CLI::success( 'Purged.' );
	}
}
