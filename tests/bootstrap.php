<?php
/**
 * Unit test bootstrap: loads the folder logic with the few WordPress functions it needs stubbed.
 *
 * @package Medialoft
 */

define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['medialoft_test_filters'] = array();

function __( $text ) { return $text; }
function apply_filters( $hook, $value ) {
	$args = array_slice( func_get_args(), 1 );
	if ( isset( $GLOBALS['medialoft_test_filters'][ $hook ] ) ) {
		return call_user_func_array( $GLOBALS['medialoft_test_filters'][ $hook ], $args );
	}
	return $value;
}
function sanitize_text_field( $s ) { return trim( preg_replace( '/[\r\n\t ]+/', ' ', strip_tags( (string) $s ) ) ); }
function sanitize_key( $k ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $k ) ); }

require dirname( __DIR__ ) . '/includes/class-folders.php';
