<?php
/**
 * Plant Finder: REST endpoint + shortcode.
 *
 *   GET /wp-json/rootbound/v1/plant-finder?light=medium&pets=1&experience=beginner&away=0
 *
 * Results are cached per answer-set and catalog version (busts when any product is saved), sent
 * with `Cache-Control: public, s-maxage=600` so Cloudflare can serve repeat quiz answers from the
 * edge, and rate limited per IP.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Catalog;

use Rootbound\Core\Security\Hardening;
use Rootbound\Core\Security\RateLimiter;
use Rootbound\Core\Security\TransientStore;

defined( 'ABSPATH' ) || exit;

final class PlantFinderController {

	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
		add_shortcode( 'rootbound_plant_finder', array( $this, 'shortcode' ) );
		add_action( 'woocommerce_update_product', static fn() => update_option( 'rootbound_catalog_version', time() ) );
		add_action( 'woocommerce_product_set_stock_status', static fn() => update_option( 'rootbound_catalog_version', time() ) );
	}

	public function routes(): void {
		register_rest_route(
			'rootbound/v1',
			'/plant-finder',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'handle' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'light'      => array(
						'required' => true,
						'type'     => 'string', // WordPress only enforces `enum` when a type is declared.
						'enum'     => CareProfile::LIGHT,
					),
					'experience' => array(
						'required' => true,
						'type'     => 'string',
						'enum'     => array( 'beginner', 'some', 'expert' ),
					),
					'pets'       => array(
						'type'    => 'boolean',
						'default' => false,
					),
					'away'       => array(
						'type'    => 'boolean',
						'default' => false,
					),
				),
			)
		);
	}

	public function handle( \WP_REST_Request $req ): \WP_REST_Response {
		$limiter = new RateLimiter( new TransientStore(), 20, 0.5 );
		if ( ! $limiter->attempt( 'finder|' . Hardening::client_ip() ) ) {
			return new \WP_REST_Response( array( 'message' => 'Too many requests' ), 429, array( 'Retry-After' => (string) $limiter->retry_after( 'finder|' . Hardening::client_ip() ) ) );
		}

		$answers = array(
			'light'      => (string) $req['light'],
			'experience' => (string) $req['experience'],
			'pets'       => (bool) $req['pets'],
			'away'       => (bool) $req['away'],
		);
		try {
			PlantFinder::validate( $answers );
		} catch ( \InvalidArgumentException $e ) {
			return new \WP_REST_Response( array( 'message' => $e->getMessage() ), 400 );
		}
		$key  = 'rb_finder_' . md5( wp_json_encode( $answers ) . get_option( 'rootbound_catalog_version', 0 ) );
		$data = get_transient( $key );

		if ( ! is_array( $data ) ) {
			$catalog = array();
			$ids     = wc_get_products(
				array(
					'status'       => 'publish',
					'stock_status' => 'instock',
					'limit'        => 300,
					'return'       => 'ids',
				)
			);
			foreach ( $ids as $id ) {
				$product = wc_get_product( $id );
				$profile = $product ? CareAdmin::profile( $product ) : null;
				if ( $profile ) {
					$catalog[ $id ] = $profile;
				}
			}
			$data = array();
			foreach ( ( new PlantFinder() )->recommend( $catalog, $answers, 3 ) as $rec ) {
				$p      = wc_get_product( $rec['id'] );
				$image  = wp_get_attachment_image_url( $p->get_image_id(), 'woocommerce_thumbnail' );
				$data[] = array(
					'id'         => $rec['id'],
					'name'       => $p->get_name(),
					'url'        => $p->get_permalink(),
					'price_html' => $p->get_price_html(),
					'image'      => $image ? $image : wc_placeholder_img_src(),
					'reasons'    => $rec['reasons'],
					'add_url'    => $p->is_type( 'simple' ) ? $p->add_to_cart_url() : $p->get_permalink(),
				);
			}
			set_transient( $key, $data, HOUR_IN_SECONDS );
		}

		$response = new \WP_REST_Response( array( 'results' => $data ) );
		$response->header( 'Cache-Control', 'public, max-age=60, s-maxage=600' );
		return $response;
	}

	public function shortcode(): string {
		wp_enqueue_script(
			'rootbound-plant-finder',
			ROOTBOUND_URL . 'assets/js/plant-finder.js',
			array(),
			ROOTBOUND_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_enqueue_style( 'rootbound', ROOTBOUND_URL . 'assets/css/rootbound.css', array(), ROOTBOUND_VERSION );
		wp_localize_script( 'rootbound-plant-finder', 'RootboundFinder', array( 'endpoint' => esc_url_raw( rest_url( 'rootbound/v1/plant-finder' ) ) ) );

		ob_start();
		?>
		<form class="rb-finder" data-rb-finder novalidate>
			<fieldset>
				<legend><?php esc_html_e( 'How much light does the spot get?', 'rootbound-core' ); ?></legend>
				<div class="rb-finder__options">
				<?php
				foreach ( array(
					'low'    => __( 'Low light', 'rootbound-core' ),
					'medium' => __( 'Bright, indirect light', 'rootbound-core' ),
					'bright' => __( 'A few hours of direct sun', 'rootbound-core' ),
				) as $v => $l ) :
					?>
					<label class="rb-chip"><input type="radio" name="light" value="<?php echo esc_attr( $v ); ?>" required> <?php echo esc_html( $l ); ?></label>
				<?php endforeach; ?>
				</div>
			</fieldset>
			<fieldset>
				<legend><?php esc_html_e( 'How much experience do you have with houseplants?', 'rootbound-core' ); ?></legend>
				<div class="rb-finder__options">
				<?php
				foreach ( array(
					'beginner' => __( 'This is my first', 'rootbound-core' ),
					'some'     => __( 'Some experience', 'rootbound-core' ),
					'expert'   => __( 'Very experienced', 'rootbound-core' ),
				) as $v => $l ) :
					?>
					<label class="rb-chip"><input type="radio" name="experience" value="<?php echo esc_attr( $v ); ?>" required> <?php echo esc_html( $l ); ?></label>
				<?php endforeach; ?>
				</div>
			</fieldset>
			<fieldset>
				<legend><?php esc_html_e( 'Anything else we should know? (optional)', 'rootbound-core' ); ?></legend>
				<div class="rb-finder__options">
				<label class="rb-chip"><input type="checkbox" name="pets" value="1"> <?php esc_html_e( 'I have cats or dogs', 'rootbound-core' ); ?></label>
				<label class="rb-chip"><input type="checkbox" name="away" value="1"> <?php esc_html_e( 'I travel often', 'rootbound-core' ); ?></label>
				</div>
			</fieldset>
			<button type="submit" class="button alt"><?php esc_html_e( 'See recommendations', 'rootbound-core' ); ?></button>
			<div class="rb-finder__results" aria-live="polite"></div>
		</form>
		<?php
		return (string) ob_get_clean();
	}
}
