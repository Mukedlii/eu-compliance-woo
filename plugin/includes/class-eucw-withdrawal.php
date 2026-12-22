<?php
/**
 * Withdrawal button + two-step form with dated email confirmation.
 *
 * Implements the display mechanics described in Directive (EU) 2023/2673:
 * a clearly labelled withdrawal function, a confirmation step, and an
 * immediate dated confirmation. It is a tool for the shop owner; it does
 * not decide whether a withdrawal is legally effective in a given case.
 *
 * @package EU_Compliance_For_WooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class EUCW_Withdrawal {

	const POST_TYPE = 'eucw_withdrawal';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_post_type' ) );
		add_shortcode( 'eu_withdrawal_button', array( __CLASS__, 'shortcode' ) );
		add_action( 'wp_footer', array( __CLASS__, 'footer_link' ) );
		add_action( 'admin_post_eucw_withdrawal', array( __CLASS__, 'handle_submit' ) );
		add_action( 'admin_post_nopriv_eucw_withdrawal', array( __CLASS__, 'handle_submit' ) );
	}

	public static function register_post_type() {
		register_post_type(
			self::POST_TYPE,
			array(
				'label'        => __( 'Withdrawal requests', 'eu-compliance-for-woocommerce' ),
				'public'       => false,
				'show_ui'      => true,
				'show_in_menu' => 'woocommerce',
				'supports'     => array( 'title', 'editor', 'custom-fields' ),
				'capabilities' => array(
					'create_posts' => 'do_not_allow',
				),
				'map_meta_cap' => true,
			)
		);
	}

	/**
	 * Current settings.
	 *
	 * @return array
	 */
	public static function settings() {
		return eucw_sanitize_settings( get_option( 'eucw_settings', array() ) );
	}

	/**
	 * Shortcode: [eu_withdrawal_button] renders the button and form.
	 *
	 * @return string
	 */
	public static function shortcode() {
		$settings = self::settings();
		$state    = isset( $_GET['eucw_withdrawal'] ) ? sanitize_key( wp_unslash( $_GET['eucw_withdrawal'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display state only.
		ob_start();
		echo '<div class="eucw-withdrawal" id="eucw-withdrawal">';
		if ( 'done' === $state ) {
			echo '<p class="eucw-notice eucw-notice-success">' . esc_html__( 'Your withdrawal request has been received. A dated confirmation has been sent to your email address.', 'eu-compliance-for-woocommerce' ) . '</p>';
		} elseif ( 'error' === $state ) {
			echo '<p class="eucw-notice eucw-notice-error">' . esc_html__( 'Please check the form: your name, a valid email address and your order number are required.', 'eu-compliance-for-woocommerce' ) . '</p>';
			self::render_form( $settings );
		} else {
			self::render_form( $settings );
		}
		echo '</div>';
		return ob_get_clean();
	}

	/**
	 * Render the two-step form. Step 1 collects details; JavaScript-free
	 * confirmation is handled server-side: the first submit shows a
	 * confirmation screen, the second submit records the request.
	 *
	 * @param array $settings Plugin settings.
	 */
	private static function render_form( $settings ) {
		$action = admin_url( 'admin-post.php' );
		?>
		<button type="button" class="button eucw-withdrawal-toggle" onclick="var f=document.getElementById('eucw-withdrawal-form');f.hidden=!f.hidden;">
			<?php echo esc_html( $settings['withdrawal_button_label'] ); ?>
		</button>
		<form id="eucw-withdrawal-form" class="eucw-withdrawal-form" method="post" action="<?php echo esc_url( $action ); ?>" hidden>
			<input type="hidden" name="action" value="eucw_withdrawal" />
			<input type="hidden" name="eucw_step" value="details" />
			<?php wp_nonce_field( 'eucw_withdrawal' ); ?>
			<p>
				<label for="eucw-name"><?php esc_html_e( 'Your name', 'eu-compliance-for-woocommerce' ); ?> *</label><br />
				<input type="text" id="eucw-name" name="eucw_name" required autocomplete="name" />
			</p>
			<p>
				<label for="eucw-email"><?php esc_html_e( 'Your email address', 'eu-compliance-for-woocommerce' ); ?> *</label><br />
				<input type="email" id="eucw-email" name="eucw_email" required autocomplete="email" />
			</p>
			<p>
				<label for="eucw-order"><?php esc_html_e( 'Order number', 'eu-compliance-for-woocommerce' ); ?> *</label><br />
				<input type="text" id="eucw-order" name="eucw_order_number" required />
			</p>
			<p>
				<label for="eucw-message"><?php esc_html_e( 'Message (optional)', 'eu-compliance-for-woocommerce' ); ?></label><br />
				<textarea id="eucw-message" name="eucw_message" rows="3"></textarea>
			</p>
			<p>
				<button type="submit" class="button"><?php esc_html_e( 'Continue', 'eu-compliance-for-woocommerce' ); ?></button>
			</p>
		</form>
		<?php
	}

	/**
	 * Footer link to the withdrawal form, when enabled. Links to the
	 * page chosen by the shop via the eucw_withdrawal_page_url filter,
	 * defaulting to the My Account page anchor.
	 */
	public static function footer_link() {
		$settings = self::settings();
		if ( empty( $settings['withdrawal_footer_link'] ) ) {
			return;
		}
		$url = apply_filters( 'eucw_withdrawal_page_url', home_url( '/my-account/#eucw-withdrawal' ) );
		echo '<div class="eucw-footer-link"><a href="' . esc_url( $url ) . '">' . esc_html( $settings['withdrawal_button_label'] ) . '</a></div>';
	}

	/**
	 * Handle both form steps.
	 */
	public static function handle_submit() {
		if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_wpnonce'] ) ), 'eucw_withdrawal' ) ) {
			wp_die( esc_html__( 'Security check failed. Please go back and try again.', 'eu-compliance-for-woocommerce' ) );
		}
		$data = array(
			'name'         => isset( $_POST['eucw_name'] ) ? sanitize_text_field( wp_unslash( $_POST['eucw_name'] ) ) : '',
			'email'        => isset( $_POST['eucw_email'] ) ? sanitize_email( wp_unslash( $_POST['eucw_email'] ) ) : '',
			'order_number' => isset( $_POST['eucw_order_number'] ) ? sanitize_text_field( wp_unslash( $_POST['eucw_order_number'] ) ) : '',
			'message'      => isset( $_POST['eucw_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['eucw_message'] ) ) : '',
		);
		$step = isset( $_POST['eucw_step'] ) ? sanitize_key( wp_unslash( $_POST['eucw_step'] ) ) : 'details';

		if ( 'confirm' !== $step ) {
			$errors = eucw_validate_withdrawal( $data );
			if ( ! empty( $errors ) ) {
				self::redirect_back( 'error' );
			}
			self::render_confirmation( $data );
			exit;
		}

		$errors = eucw_validate_withdrawal( $data );
		if ( ! empty( $errors ) ) {
			self::redirect_back( 'error' );
		}
		self::record_request( $data );
		self::redirect_back( 'done' );
	}

	/**
	 * Step 2: show a summary and ask for explicit confirmation.
	 *
	 * @param array $data Sanitized fields.
	 */
	private static function render_confirmation( $data ) {
		$action = admin_url( 'admin-post.php' );
		get_header();
		?>
		<div class="eucw-withdrawal eucw-confirm">
			<h2><?php esc_html_e( 'Confirm withdrawal', 'eu-compliance-for-woocommerce' ); ?></h2>
			<p><?php esc_html_e( 'Please confirm that you want to withdraw from the contract for the order below. You will receive a dated confirmation by email immediately after confirming.', 'eu-compliance-for-woocommerce' ); ?></p>
			<ul>
				<li><?php echo esc_html( sprintf( /* translators: %s: customer name */ __( 'Name: %s', 'eu-compliance-for-woocommerce' ), $data['name'] ) ); ?></li>
				<li><?php echo esc_html( sprintf( /* translators: %s: customer email */ __( 'Email: %s', 'eu-compliance-for-woocommerce' ), $data['email'] ) ); ?></li>
				<li><?php echo esc_html( sprintf( /* translators: %s: order number */ __( 'Order number: %s', 'eu-compliance-for-woocommerce' ), $data['order_number'] ) ); ?></li>
			</ul>
			<form method="post" action="<?php echo esc_url( $action ); ?>">
				<input type="hidden" name="action" value="eucw_withdrawal" />
				<input type="hidden" name="eucw_step" value="confirm" />
				<input type="hidden" name="eucw_name" value="<?php echo esc_attr( $data['name'] ); ?>" />
				<input type="hidden" name="eucw_email" value="<?php echo esc_attr( $data['email'] ); ?>" />
				<input type="hidden" name="eucw_order_number" value="<?php echo esc_attr( $data['order_number'] ); ?>" />
				<input type="hidden" name="eucw_message" value="<?php echo esc_attr( $data['message'] ); ?>" />
				<?php wp_nonce_field( 'eucw_withdrawal' ); ?>
				<button type="submit" class="button"><?php esc_html_e( 'Confirm withdrawal', 'eu-compliance-for-woocommerce' ); ?></button>
			</form>
		</div>
		<?php
		get_footer();
	}

	/**
	 * Store the request and send dated confirmations.
	 *
	 * @param array $data Sanitized fields.
	 * @return int Post ID of the stored request.
	 */
	public static function record_request( $data ) {
		$now   = current_time( 'mysql' );
		$stamp = date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), current_time( 'timestamp' ) ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested -- display stamp in site timezone.
		$post_id = wp_insert_post(
			array(
				'post_type'   => self::POST_TYPE,
				'post_status' => 'private',
				'post_title'  => sprintf( 'Order %s — %s', $data['order_number'], $data['email'] ),
				'post_content' => $data['message'],
				'meta_input'  => array(
					'_eucw_name'         => $data['name'],
					'_eucw_email'        => $data['email'],
					'_eucw_order_number' => $data['order_number'],
					'_eucw_received_at'  => $now,
				),
			)
		);

		$shop_name = get_bloginfo( 'name' );
		$subject   = sprintf( /* translators: %s: order number */ __( 'Withdrawal confirmation for order %s', 'eu-compliance-for-woocommerce' ), $data['order_number'] );
		$body      = sprintf(
			/* translators: 1: customer name, 2: order number, 3: date/time, 4: shop name */
			__( "Hello %1\$s,\n\nwe confirm receipt of your withdrawal request for order %2\$s on %3\$s.\n\nThe shop will contact you about the next steps (return of goods and refund).\n\n%4\$s", 'eu-compliance-for-woocommerce' ),
			$data['name'],
			$data['order_number'],
			$stamp,
			$shop_name
		);
		wp_mail( $data['email'], $subject, $body );

		$settings = self::settings();
		$notify   = '' !== $settings['withdrawal_notify_email'] ? $settings['withdrawal_notify_email'] : get_option( 'admin_email' );
		if ( $notify ) {
			$admin_body = sprintf(
				/* translators: 1: order number, 2: customer name, 3: customer email, 4: date/time, 5: message */
				__( "A withdrawal request was submitted.\n\nOrder: %1\$s\nName: %2\$s\nEmail: %3\$s\nReceived: %4\$s\nMessage: %5\$s", 'eu-compliance-for-woocommerce' ),
				$data['order_number'],
				$data['name'],
				$data['email'],
				$stamp,
				$data['message']
			);
			wp_mail( $notify, $subject, $admin_body );
		}
		return (int) $post_id;
	}

	/**
	 * Redirect back to the referring page with a state flag.
	 *
	 * @param string $state done|error.
	 */
	private static function redirect_back( $state ) {
		$referer = wp_get_referer();
		$url     = $referer ? $referer : home_url( '/' );
		$url     = add_query_arg( 'eucw_withdrawal', $state, $url ) . '#eucw-withdrawal';
		wp_safe_redirect( $url );
		exit;
	}
}
