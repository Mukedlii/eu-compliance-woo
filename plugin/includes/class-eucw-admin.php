<?php
/**
 * Settings screen under WooCommerce.
 *
 * @package EU_Compliance_For_WooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class EUCW_Admin {

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
	}

	public static function menu() {
		add_submenu_page(
			'woocommerce',
			__( 'EU Compliance', 'eu-compliance-for-woocommerce' ),
			__( 'EU Compliance', 'eu-compliance-for-woocommerce' ),
			'manage_woocommerce',
			'eucw-settings',
			array( __CLASS__, 'render' )
		);
	}

	public static function register_settings() {
		register_setting(
			'eucw_settings_group',
			'eucw_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => 'eucw_sanitize_settings',
				'default'           => eucw_default_settings(),
			)
		);
	}

	public static function render() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$settings = eucw_sanitize_settings( get_option( 'eucw_settings', array() ) );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'EU Compliance for WooCommerce', 'eu-compliance-for-woocommerce' ); ?></h1>
			<p><?php esc_html_e( 'Display tools that help you show EU consumer information in your shop: a withdrawal button with a two-step form and dated email confirmation, a legal-guarantee badge, the Omnibus 30-day lowest price, and GPSR product-safety fields. These tools display the information you enter; they do not provide legal advice and do not by themselves make a shop legally compliant.', 'eu-compliance-for-woocommerce' ); ?></p>
			<form method="post" action="options.php">
				<?php settings_fields( 'eucw_settings_group' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Withdrawal button', 'eu-compliance-for-woocommerce' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="eucw_settings[withdrawal_footer_link]" value="1" <?php checked( $settings['withdrawal_footer_link'], 1 ); ?> />
								<?php esc_html_e( 'Show a withdrawal link in the shop footer', 'eu-compliance-for-woocommerce' ); ?>
							</label>
							<p class="description">
								<?php esc_html_e( 'Place the form itself with the shortcode', 'eu-compliance-for-woocommerce' ); ?>
								<code>[eu_withdrawal_button]</code>
								<?php esc_html_e( 'on a page customers can reach during the withdrawal period (for example My Account or a dedicated page). The footer link points to My Account by default; use the eucw_withdrawal_page_url filter to change it.', 'eu-compliance-for-woocommerce' ); ?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="eucw-button-label"><?php esc_html_e( 'Button label', 'eu-compliance-for-woocommerce' ); ?></label></th>
						<td>
							<input type="text" id="eucw-button-label" class="regular-text" name="eucw_settings[withdrawal_button_label]" value="<?php echo esc_attr( $settings['withdrawal_button_label'] ); ?>" />
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="eucw-notify-email"><?php esc_html_e( 'Notification email', 'eu-compliance-for-woocommerce' ); ?></label></th>
						<td>
							<input type="email" id="eucw-notify-email" class="regular-text" name="eucw_settings[withdrawal_notify_email]" value="<?php echo esc_attr( $settings['withdrawal_notify_email'] ); ?>" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>" />
							<p class="description"><?php esc_html_e( 'Withdrawal requests are emailed here. Leave empty to use the site admin email. Requests are also stored under WooCommerce → Withdrawal requests.', 'eu-compliance-for-woocommerce' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Product page', 'eu-compliance-for-woocommerce' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="eucw_settings[warranty_badge]" value="1" <?php checked( $settings['warranty_badge'], 1 ); ?> />
								<?php esc_html_e( 'Show the 2-year legal-guarantee badge on product pages', 'eu-compliance-for-woocommerce' ); ?>
							</label><br />
							<label>
								<input type="checkbox" name="eucw_settings[omnibus_display]" value="1" <?php checked( $settings['omnibus_display'], 1 ); ?> />
								<?php esc_html_e( 'Show the lowest price of the last 30 days on sale products (Omnibus)', 'eu-compliance-for-woocommerce' ); ?>
							</label><br />
							<label>
								<input type="checkbox" name="eucw_settings[gpsr_display]" value="1" <?php checked( $settings['gpsr_display'], 1 ); ?> />
								<?php esc_html_e( 'Show the Product safety tab when GPSR fields are filled in', 'eu-compliance-for-woocommerce' ); ?>
							</label>
							<p class="description"><?php esc_html_e( 'GPSR manufacturer and EU responsible-person fields are edited on each product, in Product data → General.', 'eu-compliance-for-woocommerce' ); ?></p>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
			<hr />
			<p>
				<?php esc_html_e( 'A separate Pro add-on is planned with packaging-document generation (PPWR declaration and technical dossier), EPR report export and an evidence log. It is not part of this free plugin and nothing in this plugin is restricted without it.', 'eu-compliance-for-woocommerce' ); ?>
				<a href="https://eu-compliance-woo.vercel.app/" target="_blank" rel="noopener"><?php esc_html_e( 'Join the Pro waitlist', 'eu-compliance-for-woocommerce' ); ?></a>
			</p>
		</div>
		<?php
	}
}
