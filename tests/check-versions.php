<?php
/**
 * Checks that tests/versions.json lists every released WordPress version and
 * the PHP versions it supports, from the plugin's minimum versions up.
 *
 * Usage: php tests/check-versions.php
 */

// Tries up to five times, as GitHub's file server sometimes answers with an error.
function fetch_json( $url ) {
	$context = stream_context_create( array( 'http' => array( 'timeout' => 20 ) ) );
	for ( $attempt = 1; $attempt <= 5; $attempt++ ) {
		if ( $attempt > 1 ) {
			sleep( 2 ** ( $attempt - 2 ) );
		}
		$json = file_get_contents( $url, false, $context );
		$data = false === $json ? null : json_decode( $json, true );
		if ( is_array( $data ) && $data ) {
			return $data;
		}
	}
	fwrite( STDERR, "Could not read $url\n" );
	exit( 2 );
}

$header = file_get_contents( dirname( __DIR__ ) . '/pc-google-analytics.php' );
if ( ! preg_match( '/Requires at least:\s*([\d.]+)/', $header, $min_wordpress ) || ! preg_match( '/Requires PHP:\s*([\d.]+)/', $header, $min_php ) ) {
	fwrite( STDERR, "Could not read the minimum versions from the plugin header.\n" );
	exit( 2 );
}

$released = array();
foreach ( array_keys( fetch_json( 'https://api.wordpress.org/core/stable-check/1.0/' ) ) as $version ) {
	if ( preg_match( '/^\d+\.\d+/', $version, $match ) ) {
		$released[ $match[0] ] = true;
	}
}

$expected = array();
foreach ( fetch_json( 'https://raw.githubusercontent.com/WordPress/wordpress-develop/trunk/.version-support-php.json' ) as $branch => $php_versions ) {
	$branch = str_replace( '-', '.', $branch );
	if ( ! isset( $released[ $branch ] ) || version_compare( $branch, $min_wordpress[1], '<' ) ) {
		continue;
	}
	foreach ( $php_versions as $php ) {
		if ( version_compare( $php, $min_php[1], '>=' ) ) {
			$expected[] = "WordPress $branch, PHP $php";
		}
	}
}

$listed = array();
foreach ( json_decode( file_get_contents( __DIR__ . '/versions.json' ), true ) as $branch => $php_versions ) {
	foreach ( $php_versions as $php ) {
		$listed[] = "WordPress $branch, PHP $php";
	}
}

$missing = array_diff( $expected, $listed );
$extra   = array_diff( $listed, $expected );
foreach ( $missing as $pair ) {
	echo "Missing from tests/versions.json: $pair\n";
}
foreach ( $extra as $pair ) {
	echo "In tests/versions.json but not supported: $pair\n";
}
if ( $missing || $extra ) {
	exit( 1 );
}
echo count( $listed ) . " pairs, up to date.\n";
