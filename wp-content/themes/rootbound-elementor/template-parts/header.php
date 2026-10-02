<?php
/**
 * Site header: logo, primary navigation, live search, account and cart.
 * Overrides Hello Elementor's template-parts/header.php.
 *
 * @package RootboundElementor
 */

defined( 'ABSPATH' ) || exit;

$rootbound_has_woo = class_exists( 'WooCommerce' );
?>
<a class="rb-skip-link screen-reader-text" href="#content"><?php esc_html_e( 'Skip to content', 'rootbound-elementor' ); ?></a>
<header class="rb-header" data-rb-header>
	<div class="rb-container rb-header__inner">
		<button type="button" class="rb-header__icon rb-header__menu-toggle" aria-controls="rb-nav" aria-expanded="false" data-rb-nav-toggle>
			<?php echo rootbound_icon( 'menu' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
			<span class="screen-reader-text"><?php esc_html_e( 'Menu', 'rootbound-elementor' ); ?></span>
		</button>

		<a class="rb-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
			<svg class="rb-logo__mark" width="34" height="34" viewBox="0 0 34 34" aria-hidden="true" focusable="false">
				<circle cx="17" cy="17" r="17" fill="currentColor"/>
				<g fill="none" stroke="#fff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17 23V13"/><path d="M17 16c-4 0-6.2-2.4-6.2-6.2 3.9 0 6.2 2.3 6.2 6.2Z"/><path d="M17 14c0-3.6 2.2-5.8 5.8-5.8 0 3.6-2.2 5.8-5.8 5.8Z"/><path d="M11 23h12M14 26.5l3-3.5 3 3.5"/></g>
			</svg>
			<span class="rb-logo__text"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></span>
		</a>

		<nav id="rb-nav" class="rb-nav" aria-label="<?php esc_attr_e( 'Main', 'rootbound-elementor' ); ?>" data-rb-nav>
			<div class="rb-nav__head">
				<span class="rb-nav__title"><?php esc_html_e( 'Menu', 'rootbound-elementor' ); ?></span>
				<button type="button" class="rb-header__icon" data-rb-nav-close>
					<?php echo rootbound_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
					<span class="screen-reader-text"><?php esc_html_e( 'Close menu', 'rootbound-elementor' ); ?></span>
				</button>
			</div>
			<?php
			if ( has_nav_menu( 'rootbound-primary' ) ) {
				wp_nav_menu(
					array(
						'theme_location' => 'rootbound-primary',
						'container'      => false,
						'menu_class'     => 'rb-nav__list',
						'depth'          => 1,
					)
				);
			} elseif ( $rootbound_has_woo ) {
				// Fallback until a menu is assigned: shop + top-level product categories.
				echo '<ul class="rb-nav__list">';
				printf( '<li><a href="%s">%s</a></li>', esc_url( wc_get_page_permalink( 'shop' ) ), esc_html__( 'Shop all', 'rootbound-elementor' ) );
				foreach ( rootbound_product_categories() as $rootbound_cat ) {
					printf( '<li><a href="%s">%s</a></li>', esc_url( get_term_link( $rootbound_cat ) ), esc_html( $rootbound_cat->name ) );
				}
				echo '</ul>';
			}
			?>
		</nav>

		<div class="rb-header__actions">
			<?php if ( $rootbound_has_woo ) : ?>
				<button type="button" class="rb-header__icon" aria-controls="rb-search" aria-expanded="false" data-rb-search-toggle>
					<?php echo rootbound_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
					<span class="screen-reader-text"><?php esc_html_e( 'Search', 'rootbound-elementor' ); ?></span>
				</button>
				<a class="rb-header__icon rb-header__account" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>">
					<?php echo rootbound_icon( 'user' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
					<span class="screen-reader-text"><?php esc_html_e( 'Account', 'rootbound-elementor' ); ?></span>
				</a>
				<?php echo rootbound_cart_link(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
			<?php endif; ?>
		</div>
	</div>

	<?php if ( $rootbound_has_woo ) : ?>
		<div id="rb-search" class="rb-search" hidden data-rb-search>
			<div class="rb-container">
				<form role="search" method="get" class="rb-search__form" action="<?php echo esc_url( home_url( '/' ) ); ?>" data-endpoint="<?php echo esc_url( rest_url( 'wc/store/v1/products' ) ); ?>">
					<label class="screen-reader-text" for="rb-search-field"><?php esc_html_e( 'Search plants', 'rootbound-elementor' ); ?></label>
					<?php echo rootbound_icon( 'search', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
					<input type="search" id="rb-search-field" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php esc_attr_e( 'Search monstera, pet-safe, terracotta…', 'rootbound-elementor' ); ?>" autocomplete="off">
					<input type="hidden" name="post_type" value="product">
					<button type="submit" class="rb-button"><?php esc_html_e( 'Search', 'rootbound-elementor' ); ?></button>
				</form>
			</div>
		</div>
	<?php endif; ?>
</header>
<div class="rb-nav-overlay" hidden data-rb-nav-overlay></div>
