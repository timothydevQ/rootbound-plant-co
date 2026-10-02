<?php
/**
 * Site footer: newsletter sign-up, link columns and legal line.
 * Overrides Hello Elementor's template-parts/footer.php.
 *
 * @package RootboundElementor
 */

defined( 'ABSPATH' ) || exit;

// Read-only display flag set by rootbound_newsletter_submit()'s redirect.
$rootbound_signup = isset( $_GET['newsletter'] ) ? sanitize_key( wp_unslash( $_GET['newsletter'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
?>
<footer class="rb-footer">
	<div class="rb-container">
		<div class="rb-footer__top">
			<div class="rb-footer__brand">
				<a class="rb-logo rb-logo--footer" href="<?php echo esc_url( home_url( '/' ) ); ?>">
					<span class="rb-logo__text"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></span>
				</a>
				<p><?php esc_html_e( 'Healthy houseplants, grown and acclimatised in our greenhouse in Howell, Michigan, and shipped Monday to Wednesday.', 'rootbound-elementor' ); ?></p>
			</div>

			<section class="rb-newsletter" aria-labelledby="rb-newsletter-title">
				<h2 id="rb-newsletter-title" class="rb-newsletter__title"><?php esc_html_e( 'Seasonal care notes, once a month', 'rootbound-elementor' ); ?></h2>
				<p class="rb-newsletter__text"><?php esc_html_e( 'What to water less in winter, when to repot, and first pick of new arrivals. Unsubscribe any time.', 'rootbound-elementor' ); ?></p>
				<form class="rb-newsletter__form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="rootbound_newsletter">
					<label class="screen-reader-text" for="rb-newsletter-email"><?php esc_html_e( 'Email address', 'rootbound-elementor' ); ?></label>
					<input type="email" id="rb-newsletter-email" name="email" required autocomplete="email" placeholder="<?php esc_attr_e( 'Your email address', 'rootbound-elementor' ); ?>">
					<?php // Honeypot: hidden from people, filled in by bots. ?>
					<input type="text" name="rootbound_hp" value="" tabindex="-1" autocomplete="off" class="rb-hp" aria-hidden="true">
					<button type="submit" class="rb-button rb-button--light"><?php esc_html_e( 'Subscribe', 'rootbound-elementor' ); ?></button>
					<?php if ( 'ok' === $rootbound_signup ) : ?>
						<p class="rb-newsletter__msg" role="status"><?php esc_html_e( 'Thanks, you\'re on the list.', 'rootbound-elementor' ); ?></p>
					<?php elseif ( 'invalid' === $rootbound_signup ) : ?>
						<p class="rb-newsletter__msg rb-newsletter__msg--error" role="alert"><?php esc_html_e( 'Please enter a valid email address.', 'rootbound-elementor' ); ?></p>
					<?php endif; ?>
				</form>
			</section>
		</div>

		<div class="rb-footer__grid">
			<?php if ( class_exists( 'WooCommerce' ) ) : ?>
				<nav class="rb-footer__col" aria-label="<?php esc_attr_e( 'Shop', 'rootbound-elementor' ); ?>">
					<h2 class="rb-footer__heading"><?php esc_html_e( 'Shop', 'rootbound-elementor' ); ?></h2>
					<ul>
						<?php
						foreach ( rootbound_product_categories() as $rootbound_cat ) {
							printf( '<li><a href="%s">%s</a></li>', esc_url( get_term_link( $rootbound_cat ) ), esc_html( $rootbound_cat->name ) );
						}
						?>
					</ul>
				</nav>
			<?php endif; ?>

			<?php
			foreach (
				array(
					'rootbound-footer-help'    => __( 'Help', 'rootbound-elementor' ),
					'rootbound-footer-company' => __( 'Company', 'rootbound-elementor' ),
				) as $rootbound_location => $rootbound_heading
			) :
				if ( ! has_nav_menu( $rootbound_location ) ) {
					continue;
				}
				?>
				<nav class="rb-footer__col" aria-label="<?php echo esc_attr( $rootbound_heading ); ?>">
					<h2 class="rb-footer__heading"><?php echo esc_html( $rootbound_heading ); ?></h2>
					<?php
					wp_nav_menu(
						array(
							'theme_location' => $rootbound_location,
							'container'      => false,
							'depth'          => 1,
						)
					);
					?>
				</nav>
			<?php endforeach; ?>
		</div>

		<div class="rb-footer__legal">
			<p>
				<?php
				/* translators: 1: year, 2: site name */
				echo esc_html( sprintf( __( '© %1$d %2$s. All rights reserved.', 'rootbound-elementor' ), (int) gmdate( 'Y' ), get_bloginfo( 'name' ) ) );
				?>
			</p>
			<p class="rb-footer__payments"><?php esc_html_e( 'Visa · Mastercard · Amex · PayPal · Apple Pay', 'rootbound-elementor' ); ?></p>
		</div>
	</div>
</footer>

