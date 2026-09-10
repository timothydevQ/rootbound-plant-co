<?php
/**
 * Care badges for the single product summary.
 *
 * @package RootboundElementor
 * @var array{care:\Rootbound\Core\Catalog\CareProfile|null} $args
 */

defined( 'ABSPATH' ) || exit;

$care = $args['care'] ?? null;
if ( ! $care || ! $care->badges() ) {
	return;
}
?>
<ul class="rb-badges" aria-label="<?php esc_attr_e( 'Plant highlights', 'rootbound-elementor' ); ?>">
	<?php foreach ( $care->badges() as $b ) : ?>
		<li class="rb-badge rb-badge--<?php echo esc_attr( $b['key'] ); ?>"><?php echo esc_html( $b['label'] ); ?></li>
	<?php endforeach; ?>
</ul>
