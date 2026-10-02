<?php
/**
 * GET /wp-json/rootbound/v1/ship-window?state=TX
 *
 * Time-dependent copy ("order in 2h 14m to ship today") can't live in edge-cached HTML,
 * so the page ships a placeholder and the browser asks this endpoint. The response is
 * cacheable for 5 minutes per state, so Cloudflare absorbs nearly all of the traffic.
 * The state comes from the geo-hint Cloudflare Worker (<body data-rb-region>), or the
 * customer's saved address.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Shipping;

use Rootbound\Core\Support\Settings;

defined( 'ABSPATH' ) || exit;

final class ShipWindowController {

	public function __construct( private Settings $settings ) {}

	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
	}

	public function routes(): void {
		register_rest_route(
			'rootbound/v1',
			'/ship-window',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => array( $this, 'handle' ),
				'args'                => array(
					'state' => array(
						'type'    => 'string',
						'default' => '',
						'pattern' => '^[A-Za-z]{0,2}$',
					),
				),
			)
		);
	}

	public function handle( \WP_REST_Request $req ): \WP_REST_Response {
		$state         = strtoupper( (string) $req['state'] );
		$now           = $this->settings->now();
		$zone          = $state ? ZoneDistance::zone( (string) $this->settings->get( 'origin_state' ), $state ) : 4;
		[ $min, $max ] = ZoneDistance::transit_days( $zone );
		$sw            = $this->settings->ship_window();
		$window        = $sw->delivery_window( $now, $min, $max );
		$climate       = $state ? ( new ClimateGuard() )->assess( $state, (int) $now->format( 'n' ) ) : null;

		$response = new \WP_REST_Response(
			array(
				'state'        => $state ? $state : null,
				'ship_date'    => $window['ship']->format( 'Y-m-d' ),
				'ship_label'   => wp_date( 'l, M j', $window['ship']->getTimestamp() ),
				'arrive_from'  => wp_date( 'M j', $window['from']->getTimestamp() ),
				'arrive_to'    => wp_date( 'M j', $window['to']->getTimestamp() ),
				// Absolute deadline, not a relative countdown: stays correct while the response sits in the edge cache.
				'cutoff_at'    => ( static fn( ?int $s ) => null === $s ? null : $now->getTimestamp() + $s )( $sw->seconds_to_cutoff( $now, $max ) ),
				'protection'   => $climate['protection'] ?? null,
				'climate_note' => $climate['note'] ?? '',
				'hold'         => (bool) ( $climate['hold'] ?? false ),
			)
		);
		$response->header( 'Cache-Control', 'public, max-age=60, s-maxage=300' );
		return $response;
	}
}
