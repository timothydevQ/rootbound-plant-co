<?php
/**
 * Care guide tab.
 *
 * @package RootboundElementor
 * @var array{care:\Rootbound\Core\Catalog\CareProfile|null} $args
 */

defined( 'ABSPATH' ) || exit;

$care = $args['care'] ?? null;
if ( ! $care ) {
	return;
}
$rows = array(
	array( __( 'Light', 'rootbound-elementor' ), $care->light_label() ),
	array( __( 'Water', 'rootbound-elementor' ), $care->water_label() ),
	array( __( 'Humidity', 'rootbound-elementor' ), ucfirst( $care->humidity ) ),
	array( __( 'Difficulty', 'rootbound-elementor' ), $care->difficulty_label() ),
	array( __( 'Pets', 'rootbound-elementor' ), $care->pet_safe ? __( 'Non-toxic to cats and dogs', 'rootbound-elementor' ) : __( 'Toxic if eaten. Keep away from pets that chew leaves.', 'rootbound-elementor' ) ),
	/* translators: %d: inches */
	array( __( 'Ships in', 'rootbound-elementor' ), sprintf( __( '%d" nursery pot, ready to place in a decorative planter', 'rootbound-elementor' ), $care->pot_inches ) ),
);
?>
<dl class="rb-care">
	<?php foreach ( $rows as [ $label, $value ] ) : ?>
		<div class="rb-care__row">
			<dt><?php echo esc_html( $label ); ?></dt>
			<dd><?php echo esc_html( $value ); ?></dd>
		</div>
	<?php endforeach; ?>
</dl>
<p class="rb-care__promise">
	<strong><?php esc_html_e( '30-day guarantee', 'rootbound-elementor' ); ?></strong>
	<?php esc_html_e( 'If your plant arrives damaged or declines within its first 30 days, send us a photo and we\'ll replace it.', 'rootbound-elementor' ); ?>
</p>
