<?php
/**
 * Pure helper functions (no WordPress calls, unit-testable).
 *
 * @package EU_Compliance_For_WooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Default plugin settings.
 *
 * @return array
 */
function eucw_default_settings() {
	return array(
		'withdrawal_footer_link' => 1,
		'withdrawal_button_label' => 'Withdraw from contract here',
		'withdrawal_notify_email' => '',
		'warranty_badge'          => 1,
		'omnibus_display'         => 1,
		'gpsr_display'            => 1,
	);
}

/**
 * Merge stored settings over defaults, keeping only known keys.
 *
 * @param mixed $stored Stored option value.
 * @return array
 */
function eucw_sanitize_settings( $stored ) {
	$settings = eucw_default_settings();
	if ( ! is_array( $stored ) ) {
		return $settings;
	}
	foreach ( array( 'withdrawal_footer_link', 'warranty_badge', 'omnibus_display', 'gpsr_display' ) as $key ) {
		if ( isset( $stored[ $key ] ) ) {
			$settings[ $key ] = $stored[ $key ] ? 1 : 0;
		}
	}
	if ( isset( $stored['withdrawal_button_label'] ) && is_string( $stored['withdrawal_button_label'] ) ) {
		$label = trim( $stored['withdrawal_button_label'] );
		if ( '' !== $label ) {
			$settings['withdrawal_button_label'] = $label;
		}
	}
	if ( isset( $stored['withdrawal_notify_email'] ) && is_string( $stored['withdrawal_notify_email'] ) ) {
		$settings['withdrawal_notify_email'] = trim( $stored['withdrawal_notify_email'] );
	}
	return $settings;
}

/**
 * Lowest price recorded within a trailing window.
 *
 * History entries are arrays with 'price' (float) and 'time' (unix ts).
 * The window is (now - days*86400, now]. Returns null when the window
 * holds no usable entry.
 *
 * @param array $history Price history entries.
 * @param int   $now     Current unix timestamp.
 * @param int   $days    Window length in days.
 * @return float|null
 */
function eucw_lowest_price_in_window( $history, $now, $days = 30 ) {
	if ( ! is_array( $history ) ) {
		return null;
	}
	$from   = $now - ( $days * 86400 );
	$lowest = null;
	foreach ( $history as $entry ) {
		if ( ! is_array( $entry ) || ! isset( $entry['price'], $entry['time'] ) ) {
			continue;
		}
		$price = (float) $entry['price'];
		$time  = (int) $entry['time'];
		if ( $price <= 0 || $time <= $from || $time > $now ) {
			continue;
		}
		if ( null === $lowest || $price < $lowest ) {
			$lowest = $price;
		}
	}
	return $lowest;
}

/**
 * Append a price point to a history, pruning entries older than the
 * retention window and skipping exact duplicates of the last point.
 *
 * @param array $history Price history entries.
 * @param float $price   New price.
 * @param int   $now     Current unix timestamp.
 * @param int   $keep_days Retention in days.
 * @return array
 */
function eucw_record_price( $history, $price, $now, $keep_days = 90 ) {
	if ( ! is_array( $history ) ) {
		$history = array();
	}
	$price = (float) $price;
	if ( $price <= 0 ) {
		return $history;
	}
	$cutoff = $now - ( $keep_days * 86400 );
	$history = array_values(
		array_filter(
			$history,
			function ( $entry ) use ( $cutoff ) {
				return is_array( $entry ) && isset( $entry['time'] ) && (int) $entry['time'] > $cutoff;
			}
		)
	);
	$last = end( $history );
	if ( false !== $last && isset( $last['price'] ) && abs( (float) $last['price'] - $price ) < 0.000001 ) {
		return $history;
	}
	$history[] = array(
		'price' => $price,
		'time'  => (int) $now,
	);
	return $history;
}

/**
 * Whether an Omnibus lowest-price line should be shown: the product is
 * on sale and a lower-or-equal reference price exists in the window that
 * differs from the current sale price.
 *
 * @param float|null $lowest     Lowest price in window.
 * @param float      $sale_price Current sale price.
 * @param float      $regular    Regular price.
 * @return bool
 */
function eucw_should_show_omnibus( $lowest, $sale_price, $regular ) {
	if ( null === $lowest ) {
		return false;
	}
	if ( $sale_price <= 0 || $regular <= 0 || $sale_price >= $regular ) {
		return false;
	}
	return abs( $lowest - $sale_price ) > 0.000001;
}

/**
 * GPSR product fields: meta key => label.
 *
 * @return array
 */
function eucw_gpsr_fields() {
	return array(
		'_eucw_gpsr_manufacturer_name'    => 'Manufacturer name',
		'_eucw_gpsr_manufacturer_address' => 'Manufacturer postal address',
		'_eucw_gpsr_manufacturer_email'   => 'Manufacturer email',
		'_eucw_gpsr_responsible_name'     => 'EU responsible person name',
		'_eucw_gpsr_responsible_address'  => 'EU responsible person postal address',
		'_eucw_gpsr_responsible_email'    => 'EU responsible person email',
		'_eucw_gpsr_product_identifier'   => 'Product identifier (type / batch / serial or GTIN)',
		'_eucw_gpsr_safety_warnings'      => 'Safety warnings and information',
	);
}

/**
 * Keep only non-empty GPSR values, in field order.
 *
 * @param array $values Meta key => value.
 * @return array Meta key => trimmed value.
 */
function eucw_nonempty_gpsr_values( $values ) {
	$out = array();
	foreach ( eucw_gpsr_fields() as $key => $label ) {
		if ( isset( $values[ $key ] ) && is_string( $values[ $key ] ) && '' !== trim( $values[ $key ] ) ) {
			$out[ $key ] = trim( $values[ $key ] );
		}
	}
	return $out;
}

/**
 * Validate a withdrawal form submission (step 1 fields).
 *
 * @param array $data Raw fields: name, email, order_number, message.
 * @return array List of error codes; empty when valid.
 */
function eucw_validate_withdrawal( $data ) {
	$errors = array();
	$name   = isset( $data['name'] ) ? trim( (string) $data['name'] ) : '';
	$email  = isset( $data['email'] ) ? trim( (string) $data['email'] ) : '';
	$order  = isset( $data['order_number'] ) ? trim( (string) $data['order_number'] ) : '';
	if ( '' === $name ) {
		$errors[] = 'name_required';
	}
	if ( '' === $email || false === filter_var( $email, FILTER_VALIDATE_EMAIL ) ) {
		$errors[] = 'email_invalid';
	}
	if ( '' === $order ) {
		$errors[] = 'order_required';
	}
	return $errors;
}
