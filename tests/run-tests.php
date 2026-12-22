<?php
/**
 * Test harness: stubbed WordPress/WooCommerce, no live site needed.
 * Usage: php tests/run-tests.php — exit 0 when all green.
 */

error_reporting( E_ALL );
define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['eucw_test_options']   = array();
$GLOBALS['eucw_test_meta']      = array();
$GLOBALS['eucw_test_mail']      = array();
$GLOBALS['eucw_test_posts']     = array();
$GLOBALS['eucw_test_can_edit']  = true;
$GLOBALS['product']             = null;

function get_option( $key, $default = false ) {
	return isset( $GLOBALS['eucw_test_options'][ $key ] ) ? $GLOBALS['eucw_test_options'][ $key ] : $default;
}
function add_action() {}
function add_filter() {}
function add_shortcode() {}
function register_post_type() {}
function ___( $s ) { return $s; }
function __( $s, $d = null ) { return $s; }
function esc_html__( $s, $d = null ) { return $s; }
function esc_html_e( $s, $d = null ) { echo $s; }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); }
function esc_url( $s ) { return $s; }
function wp_kses_post( $s ) { return $s; }
function wp_strip_all_tags( $s ) { return strip_tags( $s ); }
function get_post_meta( $id, $key, $single = false ) {
	return isset( $GLOBALS['eucw_test_meta'][ $id ][ $key ] ) ? $GLOBALS['eucw_test_meta'][ $id ][ $key ] : '';
}
function update_post_meta( $id, $key, $value ) { $GLOBALS['eucw_test_meta'][ $id ][ $key ] = $value; return true; }
function delete_post_meta( $id, $key ) { unset( $GLOBALS['eucw_test_meta'][ $id ][ $key ] ); return true; }
function current_user_can() { return $GLOBALS['eucw_test_can_edit']; }
function sanitize_textarea_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function wp_unslash( $v ) { return $v; }
function current_time( $type ) { return 'timestamp' === $type ? 1798000000 : '2026-12-22 22:30:00'; }
function date_i18n( $fmt, $ts ) { return gmdate( 'Y-m-d H:i', $ts ); }
function get_bloginfo( $k ) { return 'Test Shop'; }
function wp_insert_post( $args ) {
	$id = count( $GLOBALS['eucw_test_posts'] ) + 1;
	$GLOBALS['eucw_test_posts'][ $id ] = $args;
	return $id;
}
function wp_mail( $to, $subject, $body ) {
	$GLOBALS['eucw_test_mail'][] = array( 'to' => $to, 'subject' => $subject, 'body' => $body );
	return true;
}
function wc_price( $price ) { return '<span>' . number_format( (float) $price, 2 ) . ' EUR</span>'; }
function apply_filters( $tag, $value ) { return $value; }
function home_url( $path = '/' ) { return 'https://shop.example' . $path; }
function admin_url( $path = '' ) { return 'https://shop.example/wp-admin/' . $path; }
function wp_nonce_field( $action ) { echo '<input type="hidden" name="_wpnonce" value="test" />'; }

class EUCW_Test_Product {
	private $id; private $sale; private $regular; private $price;
	public function __construct( $id, $sale, $regular, $price ) {
		$this->id = $id; $this->sale = $sale; $this->regular = $regular; $this->price = $price;
	}
	public function get_id() { return $this->id; }
	public function is_on_sale() { return $this->sale > 0 && $this->sale < $this->regular; }
	public function get_sale_price() { return $this->sale; }
	public function get_regular_price() { return $this->regular; }
	public function get_price() { return $this->price; }
}
function wc_get_product( $id ) {
	return isset( $GLOBALS['eucw_test_products'][ $id ] ) ? $GLOBALS['eucw_test_products'][ $id ] : null;
}

require dirname( __DIR__ ) . '/plugin/includes/functions.php';
require dirname( __DIR__ ) . '/plugin/includes/class-eucw-withdrawal.php';
require dirname( __DIR__ ) . '/plugin/includes/class-eucw-product.php';

$pass = 0; $fail = 0;
function check( $name, $cond ) {
	global $pass, $fail;
	if ( $cond ) { $pass++; echo "  PASS  $name\n"; }
	else { $fail++; echo "  FAIL  $name\n"; }
}

$now = 1798000000;

// --- settings ---
$s = eucw_sanitize_settings( array( 'warranty_badge' => 0, 'withdrawal_button_label' => '  Widerruf  ', 'bogus' => 1 ) );
check( 'settings: toggle off kept', 0 === $s['warranty_badge'] );
check( 'settings: label trimmed', 'Widerruf' === $s['withdrawal_button_label'] );
check( 'settings: unknown key dropped', ! isset( $s['bogus'] ) );
check( 'settings: non-array gives defaults', eucw_default_settings() === eucw_sanitize_settings( 'x' ) );
check( 'settings: empty label falls back', 'Withdraw from contract here' === eucw_sanitize_settings( array( 'withdrawal_button_label' => ' ' ) )['withdrawal_button_label'] );

// --- omnibus pure logic ---
$hist = array(
	array( 'price' => 100.0, 'time' => $now - 40 * 86400 ),
	array( 'price' => 80.0, 'time' => $now - 10 * 86400 ),
	array( 'price' => 90.0, 'time' => $now - 2 * 86400 ),
);
check( 'omnibus: lowest in 30d window', 80.0 === eucw_lowest_price_in_window( $hist, $now, 30 ) );
check( 'omnibus: empty history null', null === eucw_lowest_price_in_window( array(), $now, 30 ) );
check( 'omnibus: future entries ignored', null === eucw_lowest_price_in_window( array( array( 'price' => 5.0, 'time' => $now + 100 ) ), $now, 30 ) );
check( 'omnibus: show when sale differs from lowest', eucw_should_show_omnibus( 80.0, 70.0, 100.0 ) );
check( 'omnibus: hide when lowest equals sale price', ! eucw_should_show_omnibus( 70.0, 70.0, 100.0 ) );
check( 'omnibus: hide when not on sale', ! eucw_should_show_omnibus( 80.0, 100.0, 100.0 ) );
check( 'omnibus: hide without history', ! eucw_should_show_omnibus( null, 70.0, 100.0 ) );

// --- price recording ---
$h = eucw_record_price( array(), 50.0, $now );
check( 'record: first price stored', 1 === count( $h ) && 50.0 === $h[0]['price'] );
$h = eucw_record_price( $h, 50.0, $now + 60 );
check( 'record: duplicate skipped', 1 === count( $h ) );
$h = eucw_record_price( $h, 45.0, $now + 120 );
check( 'record: change appended', 2 === count( $h ) );
$h = eucw_record_price( array( array( 'price' => 10.0, 'time' => $now - 100 * 86400 ) ), 45.0, $now );
check( 'record: old entries pruned', 1 === count( $h ) );
check( 'record: zero price ignored', array() === eucw_record_price( array(), 0.0, $now ) );

// --- gpsr helpers ---
check( 'gpsr: 8 fields defined', 8 === count( eucw_gpsr_fields() ) );
$v = eucw_nonempty_gpsr_values( array( '_eucw_gpsr_manufacturer_name' => ' ACME ', '_eucw_gpsr_manufacturer_email' => ' ' ) );
check( 'gpsr: empties dropped, values trimmed', array( '_eucw_gpsr_manufacturer_name' => 'ACME' ) === $v );

// --- withdrawal validation ---
check( 'withdrawal: valid data passes', array() === eucw_validate_withdrawal( array( 'name' => 'A', 'email' => 'a@example.com', 'order_number' => '123' ) ) );
check( 'withdrawal: missing name flagged', in_array( 'name_required', eucw_validate_withdrawal( array( 'email' => 'a@example.com', 'order_number' => '1' ) ), true ) );
check( 'withdrawal: bad email flagged', in_array( 'email_invalid', eucw_validate_withdrawal( array( 'name' => 'A', 'email' => 'nope', 'order_number' => '1' ) ), true ) );
check( 'withdrawal: missing order flagged', in_array( 'order_required', eucw_validate_withdrawal( array( 'name' => 'A', 'email' => 'a@example.com' ) ), true ) );

// --- withdrawal record + emails ---
$GLOBALS['eucw_test_options']['admin_email'] = 'owner@shop.example';
$GLOBALS['eucw_test_options']['date_format'] = 'Y-m-d';
$GLOBALS['eucw_test_options']['time_format'] = 'H:i';
$id = EUCW_Withdrawal::record_request( array( 'name' => 'Anna', 'email' => 'anna@example.com', 'order_number' => '1042', 'message' => 'Changed my mind' ) );
check( 'withdrawal: request stored', $id > 0 && 'eucw_withdrawal' === $GLOBALS['eucw_test_posts'][ $id ]['post_type'] );
check( 'withdrawal: received-at meta stored', '2026-12-22 22:30:00' === $GLOBALS['eucw_test_posts'][ $id ]['meta_input']['_eucw_received_at'] );
check( 'withdrawal: customer + admin emailed', 2 === count( $GLOBALS['eucw_test_mail'] ) );
check( 'withdrawal: confirmation is dated', 1 === preg_match( '/2026-12-2\d \d\d:\d\d/', $GLOBALS['eucw_test_mail'][0]['body'] ) );
check( 'withdrawal: confirmation names the order', false !== strpos( $GLOBALS['eucw_test_mail'][0]['subject'], '1042' ) );

// --- shortcode renders button + form ---
$html = EUCW_Withdrawal::shortcode();
check( 'shortcode: button label present', false !== strpos( $html, 'Withdraw from contract here' ) );
check( 'shortcode: form fields present', false !== strpos( $html, 'eucw_order_number' ) && false !== strpos( $html, 'eucw_email' ) );
check( 'shortcode: nonce present', false !== strpos( $html, '_wpnonce' ) );

// --- warranty badge ---
check( 'badge: text present', false !== strpos( EUCW_Product::warranty_badge_html(), '2-year legal guarantee' ) );
$GLOBALS['eucw_test_options']['eucw_settings'] = array( 'warranty_badge' => 0 );
check( 'badge: hidden when disabled', '' === EUCW_Product::warranty_badge_shortcode() );
$GLOBALS['eucw_test_options']['eucw_settings'] = array();

// --- omnibus render ---
$GLOBALS['product'] = new EUCW_Test_Product( 7, 70.0, 100.0, 70.0 );
update_post_meta( 7, EUCW_Product::PRICE_HISTORY_META, $hist );
ob_start(); EUCW_Product::render_omnibus_price(); $out = ob_get_clean();
check( 'omnibus render: lowest price line shown', false !== strpos( $out, 'Lowest price in the last 30 days: 80.00 EUR' ) );
$GLOBALS['product'] = new EUCW_Test_Product( 8, 0.0, 100.0, 100.0 );
ob_start(); EUCW_Product::render_omnibus_price(); $out = ob_get_clean();
check( 'omnibus render: hidden when not on sale', '' === $out );

// --- price recording via product ---
$GLOBALS['eucw_test_products'][9] = new EUCW_Test_Product( 9, 0.0, 60.0, 60.0 );
EUCW_Product::record_current_price( 9 );
$stored = get_post_meta( 9, EUCW_Product::PRICE_HISTORY_META, true );
check( 'record via product: history written', is_array( $stored ) && 1 === count( $stored ) && 60.0 === $stored[0]['price'] );

// --- gpsr save + tab ---
$_POST['_eucw_gpsr_manufacturer_name'] = 'ACME GmbH';
$_POST['_eucw_gpsr_safety_warnings']   = 'Keep away from children.';
EUCW_Product::save_gpsr_fields( 7 );
check( 'gpsr save: values stored', 'ACME GmbH' === get_post_meta( 7, '_eucw_gpsr_manufacturer_name', true ) );
$GLOBALS['product'] = new EUCW_Test_Product( 7, 70.0, 100.0, 70.0 );
$tabs = EUCW_Product::gpsr_tab( array() );
check( 'gpsr tab: added when data exists', isset( $tabs['eucw_gpsr'] ) );
ob_start(); EUCW_Product::render_gpsr_tab(); $out = ob_get_clean();
check( 'gpsr tab: renders manufacturer', false !== strpos( $out, 'ACME GmbH' ) );
$GLOBALS['product'] = new EUCW_Test_Product( 11, 0.0, 10.0, 10.0 );
check( 'gpsr tab: absent without data', ! isset( EUCW_Product::gpsr_tab( array() )['eucw_gpsr'] ) );
$GLOBALS['eucw_test_can_edit'] = false;
$_POST['_eucw_gpsr_manufacturer_name'] = 'Hacked';
EUCW_Product::save_gpsr_fields( 7 );
check( 'gpsr save: capability enforced', 'ACME GmbH' === get_post_meta( 7, '_eucw_gpsr_manufacturer_name', true ) );

echo "\n$pass passed, $fail failed\n";
exit( $fail > 0 ? 1 : 0 );
