<?php
/**
 * Contact form: [rootbound_contact_form] shortcode plus its admin-post handler.
 *
 * Messages are emailed to the store (the admin email, or the `rootbound_contact_email` option)
 * with Reply-To set to the customer, so replying from the inbox just works.
 *
 * No nonce, for the same reason as the newsletter form: the page is full-page cached and a
 * nonce would go stale. Abuse is limited by a honeypot field and a per-IP rate limit.
 * After a validation error the visitor's input is kept in a short-lived transient referenced by
 * a random token in the redirect URL, so nothing personal ends up in the URL.
 *
 * @package RootboundElementor
 */

defined( 'ABSPATH' ) || exit;

const ROOTBOUND_CONTACT_LIMIT = 5; // Messages per IP per hour.

/**
 * Topics offered in the form.
 *
 * @return array<string,string>
 */
function rootbound_contact_topics(): array {
	return array(
		'order'   => __( 'An existing order', 'rootbound-elementor' ),
		'product' => __( 'Choosing a plant', 'rootbound-elementor' ),
		'plant'   => __( 'Plant health or care', 'rootbound-elementor' ),
		'returns' => __( 'Damaged on arrival or a replacement', 'rootbound-elementor' ),
		'other'   => __( 'Something else', 'rootbound-elementor' ),
	);
}

/**
 * Validates submitted fields.
 *
 * @param array<string,string> $f Fields.
 * @return array<string,string> Field => error message.
 */
function rootbound_contact_validate( array $f ): array {
	$errors = array();
	if ( '' === $f['name'] ) {
		$errors['name'] = __( 'Please enter your name.', 'rootbound-elementor' );
	}
	if ( ! is_email( $f['email'] ) ) {
		$errors['email'] = __( 'Please enter a valid email address.', 'rootbound-elementor' );
	}
	if ( ! isset( rootbound_contact_topics()[ $f['topic'] ] ) ) {
		$errors['topic'] = __( 'Please choose a topic.', 'rootbound-elementor' );
	}
	if ( mb_strlen( $f['message'] ) < 10 ) {
		$errors['message'] = __( 'Please write a little more so we can help (10 characters or more).', 'rootbound-elementor' );
	}
	return $errors;
}

/**
 * Handles the POST and redirects back to the form.
 */
function rootbound_contact_submit(): void {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- see file docblock.
	$field  = static fn( string $k ): string => isset( $_POST[ $k ] ) ? trim( sanitize_text_field( wp_unslash( $_POST[ $k ] ) ) ) : '';
	$fields = array(
		'name'    => $field( 'name' ),
		'email'   => sanitize_email( $field( 'email' ) ),
		'topic'   => sanitize_key( $field( 'topic' ) ),
		'order'   => $field( 'order' ),
		'message' => isset( $_POST['message'] ) ? trim( sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) ) : '',
	);
	$bot    = ! empty( $_POST['rootbound_hp'] );
	// phpcs:enable

	$back = remove_query_arg( array( 'contact', 'ck' ), wp_get_referer() ? wp_get_referer() : rootbound_page_url( 'contact' ) );
	$go   = static function ( array $args ) use ( $back ): void {
		wp_safe_redirect( add_query_arg( $args, $back ) . '#rb-contact' );
		exit;
	};

	if ( $bot ) {
		$go( array( 'contact' => 'sent' ) ); // Pretend success; bots learn nothing.
	}

	$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$limit = 'rootbound_contact_' . md5( wp_salt() . $ip );
	$count = (int) get_transient( $limit );
	if ( $count >= ROOTBOUND_CONTACT_LIMIT ) {
		$go( array( 'contact' => 'limited' ) );
	}

	$errors = rootbound_contact_validate( $fields );
	if ( $errors ) {
		$token = wp_generate_password( 16, false );
		set_transient( 'rootbound_contact_form_' . $token, compact( 'fields', 'errors' ), 10 * MINUTE_IN_SECONDS );
		$go(
			array(
				'contact' => 'invalid',
				'ck'      => $token,
			)
		);
	}

	$topics = rootbound_contact_topics();
	$to     = get_option( 'rootbound_contact_email' ) ? get_option( 'rootbound_contact_email' ) : get_option( 'admin_email' );
	$body   = sprintf(
		"%s: %s\n%s: %s\n%s: %s\n%s: %s\n\n%s",
		__( 'Name', 'rootbound-elementor' ),
		$fields['name'],
		__( 'Email', 'rootbound-elementor' ),
		$fields['email'],
		__( 'Topic', 'rootbound-elementor' ),
		$topics[ $fields['topic'] ],
		__( 'Order', 'rootbound-elementor' ),
		'' !== $fields['order'] ? $fields['order'] : '—',
		$fields['message']
	);
	$sent   = wp_mail(
		$to,
		/* translators: 1: topic, 2: customer name */
		sprintf( __( '[Contact] %1$s — %2$s', 'rootbound-elementor' ), $topics[ $fields['topic'] ], $fields['name'] ),
		$body,
		array( sprintf( 'Reply-To: %s <%s>', str_replace( array( '<', '>', '"' ), '', $fields['name'] ), $fields['email'] ) )
	);

	set_transient( $limit, $count + 1, HOUR_IN_SECONDS );
	$go( array( 'contact' => $sent ? 'sent' : 'failed' ) );
}
add_action( 'admin_post_nopriv_rootbound_contact', 'rootbound_contact_submit' );
add_action( 'admin_post_rootbound_contact', 'rootbound_contact_submit' );

/**
 * Renders the form.
 */
function rootbound_contact_form(): string {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- display-only status flags.
	$status = isset( $_GET['contact'] ) ? sanitize_key( wp_unslash( $_GET['contact'] ) ) : '';
	$token  = isset( $_GET['ck'] ) ? preg_replace( '/[^A-Za-z0-9]/', '', sanitize_text_field( wp_unslash( $_GET['ck'] ) ) ) : '';
	// phpcs:enable
	$saved  = $token ? get_transient( 'rootbound_contact_form_' . $token ) : false;
	$fields = is_array( $saved ) ? $saved['fields'] : array();
	$errors = is_array( $saved ) ? $saved['errors'] : array();
	$val    = static fn( string $k ): string => (string) ( $fields[ $k ] ?? '' );

	ob_start();
	echo '<div id="rb-contact" class="rb-contact">';

	if ( 'sent' === $status ) {
		printf(
			'<div class="rb-contact__notice rb-contact__notice--ok" role="status"><strong>%s</strong> %s</div></div>',
			esc_html__( 'Thanks, your message is on its way.', 'rootbound-elementor' ),
			esc_html__( 'We reply within one business day.', 'rootbound-elementor' )
		);
		return (string) ob_get_clean();
	}

	$notices = array(
		'invalid' => __( 'Please check the highlighted fields.', 'rootbound-elementor' ),
		'limited' => __( 'You have sent several messages in the last hour. Please try again later, or email us directly.', 'rootbound-elementor' ),
		'failed'  => __( 'Sorry, your message could not be sent. Please email us directly.', 'rootbound-elementor' ),
	);
	if ( isset( $notices[ $status ] ) ) {
		printf( '<div class="rb-contact__notice rb-contact__notice--error" role="alert">%s</div>', esc_html( $notices[ $status ] ) );
	}

	$error = static function ( string $k ) use ( $errors ): string {
		return isset( $errors[ $k ] ) ? sprintf( '<p class="rb-field__error" id="rb-contact-%1$s-error">%2$s</p>', esc_attr( $k ), esc_html( $errors[ $k ] ) ) : '';
	};
	$attrs = static function ( string $k ) use ( $errors ): string {
		return isset( $errors[ $k ] ) ? sprintf( ' aria-invalid="true" aria-describedby="rb-contact-%s-error"', esc_attr( $k ) ) : '';
	};
	?>
	<form class="rb-contact__form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="rootbound_contact">
		<div class="rb-field-row">
			<p class="rb-field">
				<label for="rb-contact-name"><?php esc_html_e( 'Name', 'rootbound-elementor' ); ?></label>
				<input id="rb-contact-name" name="name" type="text" autocomplete="name" required value="<?php echo esc_attr( $val( 'name' ) ); ?>"<?php echo $attrs( 'name' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>>
				<?php echo $error( 'name' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>
			</p>
			<p class="rb-field">
				<label for="rb-contact-email"><?php esc_html_e( 'Email', 'rootbound-elementor' ); ?></label>
				<input id="rb-contact-email" name="email" type="email" autocomplete="email" required value="<?php echo esc_attr( $val( 'email' ) ); ?>"<?php echo $attrs( 'email' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>>
				<?php echo $error( 'email' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>
			</p>
		</div>
		<div class="rb-field-row">
			<p class="rb-field">
				<label for="rb-contact-topic"><?php esc_html_e( 'Topic', 'rootbound-elementor' ); ?></label>
				<select id="rb-contact-topic" name="topic" required<?php echo $attrs( 'topic' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>>
					<option value=""><?php esc_html_e( 'Choose a topic', 'rootbound-elementor' ); ?></option>
					<?php foreach ( rootbound_contact_topics() as $key => $label ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $val( 'topic' ), $key ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
				<?php echo $error( 'topic' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>
			</p>
			<p class="rb-field">
				<label for="rb-contact-order"><?php esc_html_e( 'Order number', 'rootbound-elementor' ); ?> <span class="rb-field__optional"><?php esc_html_e( '(optional)', 'rootbound-elementor' ); ?></span></label>
				<input id="rb-contact-order" name="order" type="text" inputmode="numeric" value="<?php echo esc_attr( $val( 'order' ) ); ?>">
			</p>
		</div>
		<p class="rb-field">
			<label for="rb-contact-message"><?php esc_html_e( 'Message', 'rootbound-elementor' ); ?></label>
			<textarea id="rb-contact-message" name="message" rows="6" required minlength="10"<?php echo $attrs( 'message' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>><?php echo esc_textarea( $val( 'message' ) ); ?></textarea>
			<?php echo $error( 'message' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>
		</p>
		<p class="rb-hp" aria-hidden="true">
			<label for="rb-contact-hp">Leave this empty</label>
			<input id="rb-contact-hp" type="text" name="rootbound_hp" tabindex="-1" autocomplete="off">
		</p>
		<button type="submit" class="rb-button"><?php esc_html_e( 'Send message', 'rootbound-elementor' ); ?></button>
	</form>
	</div>
	<?php
	return (string) ob_get_clean();
}
add_shortcode( 'rootbound_contact_form', 'rootbound_contact_form' );
