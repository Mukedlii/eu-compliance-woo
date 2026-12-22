<?php
/**
 * Product-page elements: legal-guarantee badge, Omnibus 30-day
 * lowest-price display, and GPSR product-safety information fields.
 *
 * @package EU_Compliance_For_WooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class EUCW_Product {

	const PRICE_HISTORY_META = '_eucw_price_history';

	public static function init() {
		add_shortcode( 'eu_warranty_badge', array( __CLASS__, 'warranty_badge_shortcode' ) );
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'render_warranty_badge' ), 25 );
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'render_omnibus_price' ), 11 );
		add_filter( 'woocommerce_product_tabs', array( __CLASS__, 'gpsr_tab' ) );
		add_action( 'woocommerce_product_options_general_product_data', array( __CLASS__, 'gpsr_fields' ) );
		add_action( 'woocommerce_process_product_meta', array( __CLASS__, 'save_gpsr_fields' ) );
		add_action( 'woocommerce_process_product_meta', array( __CLASS__, 'record_current_price' ), 20 );
		add_action( 'woocommerce_product_set_sale_price', array( __CLASS__, 'record_price_from_product' ) );
		add_action( 'woocommerce_product_set_regular_price', array( __CLASS__, 'record_price_from_product' ) );
	}

	private static function settings() {
		return eucw_sanitize_settings( get_option( 'eucw_settings', array() ) );
	}

	/**
	 * Legal-guarantee badge markup.
	 *
	 * @return string
	 */
	public static function warranty_badge_html() {
		$text = __( '2-year legal guarantee', 'eu-compliance-for-woocommerce' );
		$sub  = __( 'Statutory guarantee of conformity applies to this product.', 'eu-compliance-for-woocommerce' );
		return '<p class="eucw-warranty-badge"><span class="eucw-warranty-badge-mark" aria-hidden="true">&#10003;</span> <strong>'
			. esc_html( $text ) . '</strong><br /><span class="eucw-warranty-badge-sub">' . esc_html( $sub ) . '</span></p>';
	}

	public static function warranty_badge_shortcode() {
		$settings = self::settings();
		if ( empty( $settings['warranty_badge'] ) ) {
			return '';
		}
		return self::warranty_badge_html();
	}

	public static function render_warranty_badge() {
		echo wp_kses_post( self::warranty_badge_shortcode() );
	}

	/**
	 * Omnibus line under the price on single product pages.
	 */
	public static function render_omnibus_price() {
		global $product;
		$settings = self::settings();
		if ( empty( $settings['omnibus_display'] ) || ! $product || ! method_exists( $product, 'is_on_sale' ) || ! $product->is_on_sale() ) {
			return;
		}
		$history = get_post_meta( $product->get_id(), self::PRICE_HISTORY_META, true );
		$lowest  = eucw_lowest_price_in_window( is_array( $history ) ? $history : array(), time(), 30 );
		$sale    = (float) $product->get_sale_price();
		$regular = (float) $product->get_regular_price();
		if ( ! eucw_should_show_omnibus( $lowest, $sale, $regular ) ) {
			return;
		}
		echo '<p class="eucw-omnibus-price">'
			. esc_html( sprintf( /* translators: %s: formatted price */ __( 'Lowest price in the last 30 days: %s', 'eu-compliance-for-woocommerce' ), wp_strip_all_tags( wc_price( $lowest ) ) ) )
			. '</p>';
	}

	/**
	 * Record the product's current effective price into history.
	 *
	 * @param int $product_id Product ID.
	 */
	public static function record_current_price( $product_id ) {
		if ( ! function_exists( 'wc_get_product' ) ) {
			return;
		}
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return;
		}
		$price = (float) $product->get_price();
		if ( $price <= 0 ) {
			return;
		}
		$history = get_post_meta( $product_id, self::PRICE_HISTORY_META, true );
		$updated = eucw_record_price( is_array( $history ) ? $history : array(), $price, time() );
		if ( $updated !== $history ) {
			update_post_meta( $product_id, self::PRICE_HISTORY_META, $updated );
		}
	}

	/**
	 * Price-change hook variant receiving the product object.
	 *
	 * @param mixed $product WC_Product.
	 */
	public static function record_price_from_product( $product ) {
		if ( is_object( $product ) && method_exists( $product, 'get_id' ) ) {
			// The meta is written on product save; here we only queue the
			// effective price once WooCommerce persists the change.
			add_action(
				'woocommerce_after_product_object_save',
				function ( $saved ) use ( $product ) {
					if ( $saved->get_id() === $product->get_id() ) {
						self::record_current_price( $product->get_id() );
					}
				}
			);
		}
	}

	/**
	 * GPSR fields in the product data panel.
	 */
	public static function gpsr_fields() {
		global $post;
		echo '<div class="options_group eucw-gpsr-fields">';
		echo '<p class="form-field"><strong>' . esc_html__( 'Product safety information (GPSR)', 'eu-compliance-for-woocommerce' ) . '</strong></p>';
		foreach ( eucw_gpsr_fields() as $key => $label ) {
			$value = $post ? get_post_meta( $post->ID, $key, true ) : '';
			if ( '_eucw_gpsr_safety_warnings' === $key || false !== strpos( $key, '_address' ) ) {
				woocommerce_wp_textarea_input(
					array(
						'id'    => $key,
						'label' => $label,
						'value' => $value,
						'rows'  => 2,
					)
				);
			} else {
				woocommerce_wp_text_input(
					array(
						'id'    => $key,
						'label' => $label,
						'value' => $value,
					)
				);
			}
		}
		echo '</div>';
	}

	/**
	 * Save GPSR fields. WooCommerce verifies its own product nonce before
	 * firing woocommerce_process_product_meta; we still check capability.
	 *
	 * @param int $product_id Product ID.
	 */
	public static function save_gpsr_fields( $product_id ) {
		if ( ! current_user_can( 'edit_post', $product_id ) ) {
			return;
		}
		foreach ( array_keys( eucw_gpsr_fields() ) as $key ) {
			if ( isset( $_POST[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce product nonce verified by core handler.
				$value = sanitize_textarea_field( wp_unslash( $_POST[ $key ] ) );
				if ( '' === $value ) {
					delete_post_meta( $product_id, $key );
				} else {
					update_post_meta( $product_id, $key, $value );
				}
			}
		}
	}

	/**
	 * Add a product-safety tab when GPSR data exists.
	 *
	 * @param array $tabs Product tabs.
	 * @return array
	 */
	public static function gpsr_tab( $tabs ) {
		global $product;
		$settings = self::settings();
		if ( empty( $settings['gpsr_display'] ) || ! $product ) {
			return $tabs;
		}
		$values = array();
		foreach ( array_keys( eucw_gpsr_fields() ) as $key ) {
			$values[ $key ] = get_post_meta( $product->get_id(), $key, true );
		}
		if ( empty( eucw_nonempty_gpsr_values( $values ) ) ) {
			return $tabs;
		}
		$tabs['eucw_gpsr'] = array(
			'title'    => __( 'Product safety', 'eu-compliance-for-woocommerce' ),
			'priority' => 30,
			'callback' => array( __CLASS__, 'render_gpsr_tab' ),
		);
		return $tabs;
	}

	public static function render_gpsr_tab() {
		global $product;
		if ( ! $product ) {
			return;
		}
		$values = array();
		foreach ( array_keys( eucw_gpsr_fields() ) as $key ) {
			$values[ $key ] = get_post_meta( $product->get_id(), $key, true );
		}
		$values = eucw_nonempty_gpsr_values( $values );
		if ( empty( $values ) ) {
			return;
		}
		echo '<dl class="eucw-gpsr-list">';
		$labels = eucw_gpsr_fields();
		foreach ( $values as $key => $value ) {
			echo '<dt>' . esc_html( $labels[ $key ] ) . '</dt>';
			echo '<dd>' . nl2br( esc_html( $value ) ) . '</dd>';
		}
		echo '</dl>';
	}
}
