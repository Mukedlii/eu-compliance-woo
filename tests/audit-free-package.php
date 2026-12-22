<?php
/**
 * Guideline 5 audit: the free wp.org package must contain no locked /
 * trialware code. Fails if any gating artifact appears under plugin/.
 * "license" is allowed only in GPL header lines.
 *
 * Usage: php tests/audit-free-package.php — exit 0 = clean.
 */

$plugin_dir = dirname( __DIR__ ) . '/plugin';

$forbidden = array(
	'is_pro',
	'load_plugin_textdomain',
	'license_key',
	'trial',
	'premium',
	'unlock',
	'paywall',
	'wp_schedule_event',
	'EUCW_Pro_',
	'class EUCW_Pro ',
	'eucw_license',
);

$files = new RecursiveIteratorIterator(
	new RecursiveDirectoryIterator( $plugin_dir, FilesystemIterator::SKIP_DOTS )
);

$hits = 0;
foreach ( $files as $file ) {
	if ( ! $file->isFile() ) {
		continue;
	}
	$path     = $file->getPathname();
	$contents = file_get_contents( $path );
	foreach ( $forbidden as $pattern ) {
		if ( false !== stripos( $contents, $pattern ) ) {
			echo '  FAIL  ' . $pattern . ' found in ' . str_replace( $plugin_dir . '/', 'plugin/', $path ) . "\n";
			$hits++;
		}
	}
	// "license" may appear only in GPL header/readme lines.
	foreach ( explode( "\n", $contents ) as $line ) {
		if ( false !== stripos( $line, 'license' )
			&& false === stripos( $line, 'gpl' )
			&& false === stripos( $line, 'gnu.org/licenses' ) ) {
			echo '  FAIL  non-GPL "license" mention in ' . str_replace( $plugin_dir . '/', 'plugin/', $path ) . ': ' . trim( $line ) . "\n";
			$hits++;
		}
	}
}

if ( 0 === $hits ) {
	echo '  PASS  free package contains no locked-feature code (' . count( $forbidden ) . " patterns + license-line check)\n";
}
exit( $hits > 0 ? 1 : 0 );
