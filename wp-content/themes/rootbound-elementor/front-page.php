<?php
/**
 * Homepage.
 *
 * Built in the theme (not Elementor data) so it is versioned with the code and renders on a
 * fresh install. Products come from WooCommerce: "Featured" products fill the best-sellers row,
 * and category tiles use each category's thumbnail.
 *
 * @package RootboundElementor
 */

defined( 'ABSPATH' ) || exit;

get_header();

$rootbound_woo      = class_exists( 'WooCommerce' );
$rootbound_shop_url = $rootbound_woo ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
$rootbound_finder   = rootbound_page_url( 'plant-finder' );
$rootbound_term_url = static function ( string $slug ) use ( $rootbound_shop_url ): string {
	$link = get_term_link( $slug, 'product_cat' );
	return is_wp_error( $link ) ? $rootbound_shop_url : $link;
};
$rootbound_arrow    = rootbound_icon( 'arrow', 18 );
?>
<main id="content" class="rb-home">

	<section class="rb-hero" aria-labelledby="rb-hero-title">
		<div class="rb-hero__media">
			<?php
			rootbound_site_image(
				'hero-living-room',
				'full',
				array(
					'alt'           => '',
					'loading'       => 'eager',
					'fetchpriority' => 'high',
					'sizes'         => '100vw',
				)
			);
			?>
		</div>
		<div class="rb-container rb-hero__content">
			<p class="rb-eyebrow"><?php esc_html_e( 'Grown in Michigan, shipped with care', 'rootbound-elementor' ); ?></p>
			<h1 id="rb-hero-title" class="rb-hero__title"><?php esc_html_e( 'Plants that thrive where you actually live.', 'rootbound-elementor' ); ?></h1>
			<p class="rb-hero__text"><?php esc_html_e( 'Healthy, greenhouse-acclimatised houseplants with honest care guides, weather-safe packing and a 30-day guarantee.', 'rootbound-elementor' ); ?></p>
			<div class="rb-hero__actions">
				<a class="rb-button rb-button--light" href="<?php echo esc_url( $rootbound_shop_url ); ?>"><?php esc_html_e( 'Shop plants', 'rootbound-elementor' ); ?></a>
				<a class="rb-button rb-button--ghost" href="<?php echo esc_url( $rootbound_finder ); ?>"><?php esc_html_e( 'Find your plant', 'rootbound-elementor' ); ?></a>
			</div>
		</div>
	</section>

	<section class="rb-values" aria-label="<?php esc_attr_e( 'Why shop with us', 'rootbound-elementor' ); ?>">
		<ul class="rb-container rb-values__list">
			<li>
				<?php echo rootbound_icon( 'truck', 26 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
				<div><strong><?php esc_html_e( 'Free shipping over $99', 'rootbound-elementor' ); ?></strong><span><?php esc_html_e( 'Ships Monday to Wednesday', 'rootbound-elementor' ); ?></span></div>
			</li>
			<li>
				<?php echo rootbound_icon( 'shield', 26 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
				<div><strong><?php esc_html_e( '30-day guarantee', 'rootbound-elementor' ); ?></strong><span><?php esc_html_e( 'Replaced if it arrives unhappy', 'rootbound-elementor' ); ?></span></div>
			</li>
			<li>
				<?php echo rootbound_icon( 'sun', 26 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
				<div><strong><?php esc_html_e( 'Weather-safe packing', 'rootbound-elementor' ); ?></strong><span><?php esc_html_e( 'Heat and cool packs included', 'rootbound-elementor' ); ?></span></div>
			</li>
			<li>
				<?php echo rootbound_icon( 'paw', 26 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
				<div><strong><?php esc_html_e( 'Pet-safe, clearly labelled', 'rootbound-elementor' ); ?></strong><span><?php esc_html_e( 'Checked against the ASPCA list', 'rootbound-elementor' ); ?></span></div>
			</li>
		</ul>
	</section>

	<?php if ( $rootbound_woo ) : ?>
		<?php $rootbound_cats = rootbound_product_categories(); ?>
		<?php if ( $rootbound_cats ) : ?>
			<section class="rb-section" aria-labelledby="rb-cats-title">
				<div class="rb-container">
					<div class="rb-section__head">
						<h2 id="rb-cats-title" class="rb-section__title"><?php esc_html_e( 'Shop by category', 'rootbound-elementor' ); ?></h2>
						<a class="rb-link-arrow" href="<?php echo esc_url( $rootbound_shop_url ); ?>"><?php esc_html_e( 'View all plants', 'rootbound-elementor' ); ?><?php echo $rootbound_arrow; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></a>
					</div>
					<ul class="rb-cats">
						<?php foreach ( $rootbound_cats as $rootbound_cat ) : ?>
							<li class="rb-cat">
								<a href="<?php echo esc_url( get_term_link( $rootbound_cat ) ); ?>">
									<span class="rb-cat__media">
										<?php
										$rootbound_thumb = (int) get_term_meta( $rootbound_cat->term_id, 'thumbnail_id', true );
										if ( $rootbound_thumb ) {
											echo wp_get_attachment_image(
												$rootbound_thumb,
												'woocommerce_thumbnail',
												false,
												array(
													'alt' => '',
													'sizes' => '(min-width: 1100px) 160px, (min-width: 700px) 22vw, 45vw',
												)
											);
										}
										?>
									</span>
									<span class="rb-cat__name"><?php echo esc_html( $rootbound_cat->name ); ?></span>
									<span class="rb-cat__count">
										<?php
										/* translators: %d: number of products */
										echo esc_html( sprintf( _n( '%d product', '%d products', $rootbound_cat->count, 'rootbound-elementor' ), $rootbound_cat->count ) );
										?>
									</span>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			</section>
		<?php endif; ?>

		<section class="rb-section rb-section--tint" aria-labelledby="rb-featured-title">
			<div class="rb-container">
				<div class="rb-section__head">
					<h2 id="rb-featured-title" class="rb-section__title"><?php esc_html_e( 'Customer favourites', 'rootbound-elementor' ); ?></h2>
					<a class="rb-link-arrow" href="<?php echo esc_url( $rootbound_shop_url ); ?>"><?php esc_html_e( 'Shop all', 'rootbound-elementor' ); ?><?php echo $rootbound_arrow; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></a>
				</div>
				<?php echo do_shortcode( '[products visibility="featured" limit="8" columns="4" orderby="menu_order title"]' ); ?>
			</div>
		</section>

		<section class="rb-finder-cta" aria-labelledby="rb-finder-cta-title">
			<div class="rb-container rb-finder-cta__inner">
				<div>
					<p class="rb-eyebrow"><?php esc_html_e( 'Not sure where to start?', 'rootbound-elementor' ); ?></p>
					<h2 id="rb-finder-cta-title" class="rb-finder-cta__title"><?php esc_html_e( 'Tell us about your space. We\'ll match the plant.', 'rootbound-elementor' ); ?></h2>
					<p><?php esc_html_e( 'Four quick questions about your light, your routine and your pets, and the Plant Finder suggests the plants most likely to thrive.', 'rootbound-elementor' ); ?></p>
					<a class="rb-button rb-button--light" href="<?php echo esc_url( $rootbound_finder ); ?>"><?php esc_html_e( 'Start the Plant Finder', 'rootbound-elementor' ); ?></a>
				</div>
				<ul class="rb-quickpicks" aria-label="<?php esc_attr_e( 'Popular starting points', 'rootbound-elementor' ); ?>">
					<li><a href="<?php echo esc_url( $rootbound_term_url( 'easy-care' ) ); ?>"><?php echo rootbound_icon( 'sprout', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span><strong><?php esc_html_e( 'I\'m new to plants', 'rootbound-elementor' ); ?></strong><?php esc_html_e( 'Forgiving, easy-care picks', 'rootbound-elementor' ); ?></span></a></li>
					<li><a href="<?php echo esc_url( $rootbound_term_url( 'pet-safe' ) ); ?>"><?php echo rootbound_icon( 'paw', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span><strong><?php esc_html_e( 'I have a cat or dog', 'rootbound-elementor' ); ?></strong><?php esc_html_e( 'Non-toxic plants only', 'rootbound-elementor' ); ?></span></a></li>
					<li><a href="<?php echo esc_url( $rootbound_term_url( 'trees' ) ); ?>"><?php echo rootbound_icon( 'sun', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span><strong><?php esc_html_e( 'I have a sunny corner', 'rootbound-elementor' ); ?></strong><?php esc_html_e( 'Statement indoor trees', 'rootbound-elementor' ); ?></span></a></li>
				</ul>
			</div>
		</section>
	<?php endif; ?>

	<section class="rb-story" aria-labelledby="rb-story-title">
		<div class="rb-container rb-story__inner">
			<div class="rb-story__media">
				<?php rootbound_site_image( 'story-greenhouse', 'large', array( 'alt' => __( 'Inside a greenhouse: rows of potted plants along a narrow walkway under a glass roof', 'rootbound-elementor' ) ) ); ?>
			</div>
			<div class="rb-story__content">
				<p class="rb-eyebrow"><?php esc_html_e( 'From our greenhouse', 'rootbound-elementor' ); ?></p>
				<h2 id="rb-story-title" class="rb-story__title"><?php esc_html_e( 'Grown slowly. Shipped when the weather is right.', 'rootbound-elementor' ); ?></h2>
				<p><?php esc_html_e( 'Every plant spends at least three weeks adjusting to indoor light before it leaves us, so it settles into your home instead of sulking. We check the forecast at your address before we ship, and hold orders through a cold snap rather than risk it.', 'rootbound-elementor' ); ?></p>
				<ul class="rb-story__points">
					<li><?php esc_html_e( 'Shipped Monday to Wednesday, never stuck in a weekend depot', 'rootbound-elementor' ); ?></li>
					<li><?php esc_html_e( 'Paper-based packing and compostable fill', 'rootbound-elementor' ); ?></li>
					<li><?php esc_html_e( 'A care guide written for real homes with every plant', 'rootbound-elementor' ); ?></li>
				</ul>
				<a class="rb-button" href="<?php echo esc_url( rootbound_page_url( 'about' ) ); ?>"><?php esc_html_e( 'Our story', 'rootbound-elementor' ); ?></a>
			</div>
		</div>
	</section>

	<?php if ( $rootbound_woo && term_exists( 'bundle-eligible', 'product_cat' ) ) : ?>
		<section class="rb-section" aria-labelledby="rb-bundle-title">
			<div class="rb-container">
				<div class="rb-section__head">
					<div>
						<h2 id="rb-bundle-title" class="rb-section__title"><?php esc_html_e( 'Mix & match', 'rootbound-elementor' ); ?></h2>
						<p class="rb-section__lede"><?php esc_html_e( 'Any three for 10% off, five or more for 15% off. Applied in your cart.', 'rootbound-elementor' ); ?></p>
					</div>
					<a class="rb-link-arrow" href="<?php echo esc_url( $rootbound_term_url( 'bundle-eligible' ) ); ?>"><?php esc_html_e( 'See all mix & match', 'rootbound-elementor' ); ?><?php echo $rootbound_arrow; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></a>
				</div>
				<?php echo do_shortcode( '[products category="bundle-eligible" limit="4" columns="4" orderby="popularity"]' ); ?>
			</div>
		</section>
	<?php endif; ?>

</main>
<?php
get_footer();
