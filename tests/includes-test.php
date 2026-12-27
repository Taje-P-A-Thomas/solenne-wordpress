<?php
/**
 * Every file that the code loads with require or include (by a fixed path) exists,
 * so a file split into parts cannot lose one of them.
 *
 * Run: php tests/includes-test.php
 */

$root    = dirname( __DIR__ );
$skip    = '#/(vendor|tests|node_modules|ipsum|neve)/#';
$checked = 0;
$missing = array();

$files = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ) );
foreach ( $files as $file ) {
	$path = $file->getPathname();
	if ( substr( $path, -4 ) !== '.php' || preg_match( $skip, substr( $path, strlen( $root ) ) ) ) {
		continue;
	}
	$code = file_get_contents( $path );
	if ( ! preg_match_all( "#\\b(?:require|include)(?:_once)?\\s*\\(?\\s*(CW_DIR|__DIR__)\\s*\\.\\s*'([^']+)'\\s*\\)?\\s*;#", $code, $found, PREG_SET_ORDER ) ) {
		continue;
	}
	foreach ( $found as $m ) {
		if ( '__DIR__' === $m[1] ) {
			$base = dirname( $path );
		} else {
			// CW_DIR is the theme folder: the nearest folder above this file with a functions.php.
			$base = dirname( $path );
			while ( ! file_exists( $base . '/functions.php' ) && strlen( $base ) > strlen( $root ) ) {
				$base = dirname( $base );
			}
		}
		++$checked;
		if ( ! file_exists( $base . $m[2] ) ) {
			$missing[] = substr( $path, strlen( $root ) + 1 ) . ' loads ' . $m[2];
		}
	}
}

if ( $missing ) {
	fwrite( STDERR, "Missing files:\n  " . implode( "\n  ", $missing ) . "\n" );
	exit( 1 );
}
echo "ok - all {$checked} files loaded by path exist\n";
