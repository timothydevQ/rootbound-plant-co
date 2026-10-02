<?php
/**
 * Creates the store's content pages and menus, sets the static front page and removes
 * WordPress's sample content.
 *
 * Run with: wp eval-file /scripts/catalog/pages.php  (after seed.php, so categories exist)
 * Idempotent: pages are matched by slug and their content refreshed.
 *
 * @package RootboundPlantCo
 */

defined( 'ABSPATH' ) || exit;

$email = 'hello@rootbound.example';

$p  = static fn( string $text ) => "<!-- wp:paragraph -->\n<p>{$text}</p>\n<!-- /wp:paragraph -->\n\n";
$h2 = static fn( string $text ) => "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">{$text}</h2>\n<!-- /wp:heading -->\n\n";
$ul = static function ( array $items ): string {
	$li = implode( '', array_map( static fn( $i ) => "<!-- wp:list-item -->\n<li>{$i}</li>\n<!-- /wp:list-item -->\n", $items ) );
	return "<!-- wp:list -->\n<ul class=\"wp-block-list\">{$li}</ul>\n<!-- /wp:list -->\n\n";
};
$qa = static fn( string $q, string $a ) => "<!-- wp:details -->\n<details class=\"wp-block-details\"><summary>{$q}</summary><!-- wp:paragraph -->\n<p>{$a}</p>\n<!-- /wp:paragraph --></details>\n<!-- /wp:details -->\n\n";
$sc = static fn( string $code ) => "<!-- wp:shortcode -->\n{$code}\n<!-- /wp:shortcode -->\n\n";

$pages = array(
	'home'               => array(
		'title'   => 'Home',
		// The homepage layout lives in the theme (front-page.php); this text is its description.
		'content' => $p( 'Rootbound Plant Co. grows and ships healthy houseplants from our greenhouse in Howell, Michigan, with care guides written for real homes.' ),
	),
	'about'              => array(
		'title'   => 'Our Story',
		'content' =>
			$p( 'Rootbound started in a single greenhouse bay in Howell, Michigan, with a simple idea: houseplants should arrive healthy, and come with advice that works in a real apartment, not a botanical garden.' )
			. $h2( 'Grown slowly, shipped carefully' )
			. $p( 'We grow most of our plants ourselves and acclimatise every one to indoor light for at least three weeks before it ships, so it does not sulk when it gets to you. We only ship Monday to Wednesday, so no plant spends a weekend in a warehouse.' )
			. $h2( 'What we stand for' )
			. $ul(
				array(
					'<strong>Healthy plants, guaranteed.</strong> If a plant arrives damaged or declines in the first 30 days, we replace it.',
					'<strong>Honest care advice.</strong> Every plant has a care guide covering light, water and how hard it really is to keep.',
					'<strong>Pet-safe, clearly labelled.</strong> We mark plants that the ASPCA lists as non-toxic, and say so plainly when a plant is not.',
					'<strong>Less plastic.</strong> Paper-based packing, compostable fill and grower pots we take back for reuse.',
				)
			)
			. $p( 'We are a small team of growers and plant nerds. Thanks for giving our plants a home.' ),
	),
	'shipping-guarantee' => array(
		'title'   => 'Shipping & Guarantee',
		'content' =>
			$h2( 'When we ship' )
			. $ul(
				array(
					'We ship Monday to Wednesday only, so plants are never stuck in transit over a weekend.',
					'Orders placed before noon ET on a ship day go out the same day.',
					'Standard delivery takes 1 to 3 business days within the continental US.',
					'Free shipping on orders over $99. Local pickup at the greenhouse is always free.',
				)
			)
			. $h2( 'Weather protection' )
			. $p( 'We check the forecast at your address before we ship. In cold weather we add a heat pack, and in a heatwave an insulated liner, at no extra cost. If it is too cold to ship safely, we hold your order until a milder week and email you first.' )
			. $h2( 'Our 30-day guarantee' )
			. $p( 'If a plant arrives damaged, or declines within 30 days of delivery, email us a photo and we will send a replacement or a refund. No need to send the plant back.' )
			. $h2( 'Where we ship' )
			. $p( 'We ship to all 50 US states. Citrus trees cannot be shipped to California, Arizona, Texas, Florida, Louisiana or Hawaii because of agricultural rules.' )
			. $p( "Questions about an order? Email <a href=\"mailto:{$email}\">{$email}</a>." ),
	),
	'plant-care'         => array(
		'title'   => 'Plant Care Basics',
		'content' =>
			$p( 'Most houseplant problems come down to three things: light, water and drainage. Get those right and almost everything else follows.' )
			. $h2( 'Light' )
			. $ul(
				array(
					'<strong>Low light</strong> means a north-facing window, or a few feet back from any window. Snake plants, ZZ plants, pothos and parlor palms cope well.',
					'<strong>Medium light</strong> is bright but indirect: near an east window, or across the room from a south one.',
					'<strong>Bright light</strong> means a south or west window with some direct sun. Fiddle leaf figs, birds of paradise, citrus and succulents want it.',
				)
			)
			. $h2( 'Water' )
			. $p( 'Water when the plant needs it, not on a schedule. Push a finger into the soil: if the top inch or two is dry, water thoroughly until it runs out of the drainage hole, then empty the saucer. Most plants need less water in winter.' )
			. $h2( 'Drainage and repotting' )
			. $p( 'Always use a pot with a drainage hole. Repot in spring, into a pot one size (about 2 inches) larger, when roots start circling the bottom or growing out of the hole.' )
			. $h2( 'When something looks wrong' )
			. $ul(
				array(
					'<strong>Yellow lower leaves, wet soil:</strong> too much water. Let it dry out further between drinks.',
					'<strong>Crispy brown edges:</strong> dry air or underwatering. Water more steadily and raise the humidity.',
					'<strong>Long, leggy stems:</strong> not enough light. Move it closer to a window.',
				)
			)
			. $p( 'Not sure which plant suits your space? Try our <a href="/plant-finder/">Plant Finder</a>.' ),
	),
	'faq'                => array(
		'title'   => 'FAQ',
		'content' =>
			$qa( 'Which days do you ship?', 'Monday to Wednesday. Orders placed before noon ET on those days ship the same day; orders placed later ship on the next ship day.' )
			. $qa( 'What if my plant arrives damaged?', 'Email us a photo within 30 days of delivery and we will replace it or refund you. You do not need to send it back.' )
			. $qa( 'Do plants come in a pot?', 'Plants ship in a plastic grower pot, which you can keep them in or move into a decorative pot with drainage. Our terracotta set is sized to fit.' )
			. $qa( 'Which plants are safe for cats and dogs?', 'Look for the "Pet-safe" badge or browse the Pet-safe category. These are plants the ASPCA lists as non-toxic. A plant can still upset a pet\'s stomach if eaten in quantity, so keep an eye on chewers.' )
			. $qa( 'How does the mix-and-match discount work?', 'Add any three plants from the Mix &amp; match collection and get 10% off them; add five or more for 15% off. The discount appears in your cart automatically.' )
			. $qa( 'Can you ship in winter?', 'Yes. We add a heat pack in cold weather. When it is too cold to ship safely, we hold the order and email you before it goes out.' )
			. $qa( 'How do gift cards work?', 'Choose an amount and add a message. The recipient gets an email with their code, which they can use at checkout across several orders for five years.' )
			. $qa( 'Which payment methods do you accept?', 'All major credit and debit cards, Apple Pay, Google Pay and PayPal.' ),
	),
	'contact'            => array(
		'title'   => 'Contact',
		'content' =>
			$p( "We read every message. Use the form below or email <a href=\"mailto:{$email}\">{$email}</a>, and we will get back to you within one business day. Plant looking unwell? Attach a photo to your email and we can usually tell you why." )
			. $sc( '[rootbound_contact_form]' )
			. $h2( 'Customer care hours' )
			. $p( 'Monday to Friday, 9am to 5pm ET.' )
			. $h2( 'Visit the greenhouse' )
			. $p( 'Rootbound Plant Co.<br>214 Greenhouse Rd<br>Howell, MI 48843' )
			. $p( 'Open for local pickup and browsing on Saturdays, 10am to 4pm.' ),
	),
	'plant-finder'       => array(
		'title'   => 'Find your plant',
		'content' =>
			$p( 'Answer four quick questions about your space and routine, and we will suggest plants that will thrive there.' )
			. $sc( '[rootbound_plant_finder]' ),
	),
);

$ids = array();
foreach ( $pages as $slug => $page ) {
	$existing = get_page_by_path( $slug );
	$postarr  = array(
		'post_type'      => 'page',
		'post_status'    => 'publish',
		'post_name'      => $slug,
		'post_title'     => $page['title'],
		'post_content'   => $page['content'],
		'comment_status' => 'closed',
	);
	if ( $existing ) {
		$postarr['ID'] = $existing->ID;
	}
	$ids[ $slug ] = wp_insert_post( wp_slash( $postarr ), true );
	if ( is_wp_error( $ids[ $slug ] ) ) {
		WP_CLI::error( "Page {$slug}: " . $ids[ $slug ]->get_error_message() );
	}
	WP_CLI::log( "  page: {$page['title']}" );
}

update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $ids['home'] );

// Remove WordPress's sample content.
$hello = get_page_by_path( 'hello-world', OBJECT, 'post' );
if ( $hello ) {
	wp_delete_post( $hello->ID, true );
}
$sample = get_page_by_path( 'sample-page' );
if ( $sample ) {
	wp_delete_post( $sample->ID, true );
}

/* ---------------------------------------------------------------- Menus */

$menu = static function ( string $name, string $location, array $items ): void {
	$existing = wp_get_nav_menu_object( $name );
	$menu_id  = $existing ? $existing->term_id : wp_create_nav_menu( $name );
	$old      = wp_get_nav_menu_items( $menu_id );
	foreach ( is_array( $old ) ? $old : array() as $item ) {
		wp_delete_post( $item->ID, true );
	}
	foreach ( $items as $i => $item ) {
		wp_update_nav_menu_item(
			$menu_id,
			0,
			$item + array(
				'menu-item-status'   => 'publish',
				'menu-item-position' => $i + 1,
			)
		);
	}
	$locations              = get_theme_mod( 'nav_menu_locations', array() );
	$locations[ $location ] = $menu_id;
	set_theme_mod( 'nav_menu_locations', $locations );
};

$cat  = static function ( string $slug ): array {
	$term = get_term_by( 'slug', $slug, 'product_cat' );
	return array(
		'menu-item-type'      => 'taxonomy',
		'menu-item-object'    => 'product_cat',
		'menu-item-object-id' => $term ? $term->term_id : 0,
		'menu-item-title'     => $term ? $term->name : $slug,
	);
};
$page = static fn( string $slug, string $title = '' ) => array(
	'menu-item-type'      => 'post_type',
	'menu-item-object'    => 'page',
	'menu-item-object-id' => $ids[ $slug ] ?? 0,
	'menu-item-title'     => $title,
);
$wc   = static fn( string $page_key, string $title ) => array(
	'menu-item-type'      => 'post_type',
	'menu-item-object'    => 'page',
	'menu-item-object-id' => wc_get_page_id( $page_key ),
	'menu-item-title'     => $title,
);

$menu(
	'Primary',
	'rootbound-primary',
	array(
		$wc( 'shop', 'Shop all' ),
		$cat( 'easy-care' ),
		$cat( 'pet-safe' ),
		$cat( 'trees' ),
		$cat( 'accessories' ),
		$cat( 'gifts' ),
		$page( 'plant-finder', 'Plant Finder' ),
	)
);
$menu( 'Footer: Help', 'rootbound-footer-help', array( $page( 'shipping-guarantee' ), $page( 'plant-care' ), $page( 'faq' ), $page( 'contact' ) ) );
$menu( 'Footer: Company', 'rootbound-footer-company', array( $page( 'about' ), $page( 'plant-finder', 'Plant Finder' ), $wc( 'myaccount', 'Your account' ) ) );

WP_CLI::success( 'Pages and menus ready.' );
