<?php
/**
 * The status check's references and colours: references read back to the right entry,
 * another site's prefix is refused, and each status gets the colour it should.
 *
 * Run: php tests/status-check-test.php
 */

define( 'ABSPATH', __DIR__ );
define( 'CW_PFX', 'test' );

/** Stand-in for WordPress's add_action: the file only registers hooks when loaded. */
function add_action() {}

/** Stand-in for get_post_meta: entry 7 is a shop order with its own number. */
function get_post_meta( $post_id, $key ) {
	return ( 7 === $post_id && '_cw_order_no' === $key ) ? 'CC-1041' : '';
}

$theme = glob( dirname( __DIR__ ) . '/*/inc/core/status-check.php' );
if ( ! $theme ) {
	fwrite( STDERR, "status-check.php not found\n" );
	exit( 1 );
}
require $theme[0];

$failed = 0;
$count  = 0;
$check  = function ( $label, $got, $want ) use ( &$failed, &$count ) {
	++$count;
	if ( $got !== $want ) {
		++$failed;
		fwrite( STDERR, "not ok - {$label}: got " . var_export( $got, true ) . ', want ' . var_export( $want, true ) . "\n" );
	}
};

$check( 'reference format', cw_ref_for( 128 ), 'TEST-128' );
$check( 'reads its own reference', cw_ref_to_id( 'TEST-128' ), 128 );
$check( 'any case and spaces', cw_ref_to_id( ' test 128 ' ), 128 );
$check( 'hash and number', cw_ref_to_id( '#128' ), 128 );
$check( 'bare number', cw_ref_to_id( '128' ), 128 );
$check( 'another prefix is refused', cw_ref_to_id( 'ABC-128' ), 0 );
$check( 'text is refused', cw_ref_to_id( 'hello' ), 0 );
$check( 'empty is refused', cw_ref_to_id( '' ), 0 );
$check( 'too long is refused', cw_ref_to_id( 'TEST-1234567890' ), 0 );

$check( 'an order keeps its order number', cw_entry_ref( 7 ), 'CC-1041' );
$check( 'other entries use the site reference', cw_entry_ref( 8 ), 'TEST-8' );

$check( 'new is waiting', cw_status_tone( 'new' ), 'pending' );
$check( 'confirmed is green', cw_status_tone( 'confirmed' ), 'success' );
$check( 'paid is green', cw_status_tone( 'paid' ), 'success' );
$check( 'cancelled is grey, not red', cw_status_tone( 'cancelled' ), 'neutral' );
$check( 'closed is grey', cw_status_tone( 'closed' ), 'neutral' );
$check( 'form can set its own', cw_status_tone( 'new', array( 'tones' => array( 'new' => 'success' ) ) ), 'success' );
$check( 'pill uses amber for waiting', false !== strpos( cw_status_pill_style( 'pending' ), '#fff3cd' ), true );
$check( 'unknown tone falls back to grey', false !== strpos( cw_status_pill_style( 'odd' ), '#e9ecef' ), true );

if ( $failed ) {
	fwrite( STDERR, "{$failed} of {$count} checks failed\n" );
	exit( 1 );
}
echo "ok - all {$count} status check rules hold\n";
