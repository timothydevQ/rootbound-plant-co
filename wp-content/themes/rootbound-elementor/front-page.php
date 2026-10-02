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
		<div class="rb-container rb-hero__inner">
			<div class="rb-hero__content">
				<p class="rb-tag"><?php esc_html_e( 'Greenhouse-grown in Howell, Michigan', 'rootbound-elementor' ); ?></p>
				<h1 id="rb-hero-title" class="rb-hero__title"><?php echo wp_kses( __( 'Plants that thrive where you <em>actually</em> live.', 'rootbound-elementor' ), array( 'em' => array() ) ); ?></h1>
				<p class="rb-hero__text"><?php esc_html_e( 'Healthy, greenhouse-acclimatised houseplants with honest care guides, weather-safe packing and a 30-day guarantee.', 'rootbound-elementor' ); ?></p>
				<div class="rb-hero__actions">
					<a class="rb-button" href="<?php echo esc_url( $rootbound_shop_url ); ?>"><?php esc_html_e( 'Shop plants', 'rootbound-elementor' ); ?></a>
					<a class="rb-button rb-button--outline" href="<?php echo esc_url( $rootbound_finder ); ?>"><?php esc_html_e( 'Find your plant', 'rootbound-elementor' ); ?></a>
				</div>
				<ul class="rb-hero__facts" aria-label="<?php esc_attr_e( 'Why shop with us', 'rootbound-elementor' ); ?>">
					<li><?php echo rootbound_icon( 'shield', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span><strong><?php esc_html_e( '30-day guarantee', 'rootbound-elementor' ); ?></strong><?php esc_html_e( 'Replaced if it arrives unhappy', 'rootbound-elementor' ); ?></span></li>
					<li><?php echo rootbound_icon( 'truck', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span><strong><?php esc_html_e( 'Free over $99', 'rootbound-elementor' ); ?></strong><?php esc_html_e( 'Ships Monday to Wednesday', 'rootbound-elementor' ); ?></span></li>
					<li><?php echo rootbound_icon( 'paw', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span><strong><?php esc_html_e( 'Pet-safe labels', 'rootbound-elementor' ); ?></strong><?php esc_html_e( 'Checked against the ASPCA list', 'rootbound-elementor' ); ?></span></li>
				</ul>
			</div>
			<div class="rb-hero__media">
				<?php
				rootbound_site_image(
					'hero-living-room',
					'full',
					array(
						'alt'           => __( 'A tall monstera beside a sofa in a bright living room with white brick walls', 'rootbound-elementor' ),
						'loading'       => 'eager',
						'fetchpriority' => 'high',
						'sizes'         => '(min-width: 1000px) 560px, 100vw',
					)
				);
				?>
				<p class="rb-hero__note">
					<?php echo rootbound_icon( 'sun', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
					<span><strong><?php esc_html_e( 'Weather-checked shipping', 'rootbound-elementor' ); ?></strong><?php esc_html_e( 'Heat and cool packs included. We hold orders through a cold snap.', 'rootbound-elementor' ); ?></span>
				</p>
			</div>
		</div>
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

		<section class="rb-section" aria-labelledby="rb-featured-title">
			<div class="rb-container">
				<div class="rb-section__head">
					<h2 id="rb-featured-title" class="rb-section__title"><?php esc_html_e( 'Customer favourites', 'rootbound-elementor' ); ?></h2>
					<a class="rb-link-arrow" href="<?php echo esc_url( $rootbound_shop_url ); ?>"><?php esc_html_e( 'Shop all', 'rootbound-elementor' ); ?><?php echo $rootbound_arrow; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></a>
				</div>
				<?php echo do_shortcode( '[products visibility="featured" limit="4" columns="4" orderby="menu_order title"]' ); ?>
			</div>
		</section>

		<section class="rb-section rb-section--flush" aria-labelledby="rb-finder-cta-title">
			<div class="rb-container">
				<div class="rb-finder-cta">
					<div class="rb-finder-cta__intro">
						<p class="rb-kicker"><?php esc_html_e( 'Plant Finder', 'rootbound-elementor' ); ?></p>
						<h2 id="rb-finder-cta-title" class="rb-finder-cta__title"><?php esc_html_e( 'Tell us about your space. We\'ll match the plant.', 'rootbound-elementor' ); ?></h2>
						<p><?php esc_html_e( 'Four quick questions about your light, your routine and your pets, and we suggest the plants most likely to thrive.', 'rootbound-elementor' ); ?></p>
						<a class="rb-button rb-button--light" href="<?php echo esc_url( $rootbound_finder ); ?>"><?php esc_html_e( 'Start the Plant Finder', 'rootbound-elementor' ); ?></a>
					</div>
					<ul class="rb-quickpicks" aria-label="<?php esc_attr_e( 'Popular starting points', 'rootbound-elementor' ); ?>">
						<li><a href="<?php echo esc_url( $rootbound_term_url( 'easy-care' ) ); ?>"><?php echo rootbound_icon( 'sprout', 24 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span><strong><?php esc_html_e( 'I\'m new to plants', 'rootbound-elementor' ); ?></strong><?php esc_html_e( 'Forgiving, easy-care picks', 'rootbound-elementor' ); ?></span><?php echo $rootbound_arrow; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></a></li>
						<li><a href="<?php echo esc_url( $rootbound_term_url( 'pet-safe' ) ); ?>"><?php echo rootbound_icon( 'paw', 24 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span><strong><?php esc_html_e( 'I have a cat or dog', 'rootbound-elementor' ); ?></strong><?php esc_html_e( 'Non-toxic plants only', 'rootbound-elementor' ); ?></span><?php echo $rootbound_arrow; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></a></li>
						<li><a href="<?php echo esc_url( $rootbound_term_url( 'trees' ) ); ?>"><?php echo rootbound_icon( 'sun', 24 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span><strong><?php esc_html_e( 'I have a sunny corner', 'rootbound-elementor' ); ?></strong><?php esc_html_e( 'Statement indoor trees', 'rootbound-elementor' ); ?></span><?php echo $rootbound_arrow; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></a></li>
					</ul>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<section class="rb-section rb-story" aria-labelledby="rb-story-title">
		<div class="rb-container rb-story__inner">
			<div class="rb-story__media">
				<?php rootbound_site_image( 'story-greenhouse', 'large', array( 'alt' => __( 'Inside a greenhouse: rows of potted plants along a narrow walkway under a glass roof', 'rootbound-elementor' ) ) ); ?>
			</div>
			<div class="rb-story__content">
				<p class="rb-kicker"><?php esc_html_e( 'From our greenhouse', 'rootbound-elementor' ); ?></p>
				<h2 id="rb-story-title" class="rb-story__title"><?php esc_html_e( 'Grown slowly. Shipped when the weather is right.', 'rootbound-elementor' ); ?></h2>
				<p><?php esc_html_e( 'Every plant spends at least three weeks adjusting to indoor light before it leaves us, so it settles into your home instead of sulking. We check the forecast at your address before we ship, and hold orders through a cold snap rather than risk it.', 'rootbound-elementor' ); ?></p>
				<dl class="rb-stats">
					<div><dt><?php esc_html_e( '3 weeks', 'rootbound-elementor' ); ?></dt><dd><?php esc_html_e( 'acclimatising to indoor light', 'rootbound-elementor' ); ?></dd></div>
					<div><dt><?php esc_html_e( 'Mon–Wed', 'rootbound-elementor' ); ?></dt><dd><?php esc_html_e( 'shipping, never a weekend depot', 'rootbound-elementor' ); ?></dd></div>
					<div><dt><?php esc_html_e( '30 days', 'rootbound-elementor' ); ?></dt><dd><?php esc_html_e( 'to settle in, or we replace it', 'rootbound-elementor' ); ?></dd></div>
				</dl>
				<a class="rb-link-arrow" href="<?php echo esc_url( rootbound_page_url( 'about' ) ); ?>"><?php esc_html_e( 'Read our story', 'rootbound-elementor' ); ?><?php echo $rootbound_arrow; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></a>
			</div>
		</div>
	</section>

	<?php if ( $rootbound_woo && term_exists( 'bundle-eligible', 'product_cat' ) ) : ?>
		<section class="rb-section" aria-labelledby="rb-bundle-title">
			<div class="rb-container">
				<div class="rb-section__head">
					<div>
						<h2 id="rb-bundle-title" class="rb-section__title"><?php esc_html_e( 'Mix & match', 'rootbound-elementor' ); ?></h2>
						<p class="rb-section__lede"><span class="rb-offer"><?php esc_html_e( '3 plants · 10% off', 'rootbound-elementor' ); ?></span> <span class="rb-offer"><?php esc_html_e( '5+ plants · 15% off', 'rootbound-elementor' ); ?></span> <?php esc_html_e( 'Applied in your cart.', 'rootbound-elementor' ); ?></p>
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
