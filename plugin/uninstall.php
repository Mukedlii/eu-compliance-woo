<?php
/**
 * Uninstall: remove plugin settings. Withdrawal request records and
 * product safety data are shop records and are kept on purpose.
 *
 * @package EU_Compliance_For_WooCommerce
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'eucw_settings' );
