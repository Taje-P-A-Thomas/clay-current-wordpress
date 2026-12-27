<?php
/**
 * Small helpers used across the theme.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Read a field saved on a post (prices, sizes, dates and so on). */
function cw_meta( $post_id, $key, $fallback = '' ) {
	$value = get_post_meta( $post_id, '_cw_' . $key, true );
	return ( '' === $value || null === $value ) ? $fallback : $value;
}

/** Money, using the currency set under Business details. */
function cw_money( $amount, $decimals = null ) {
	$amount = (float) $amount;
	if ( null === $decimals ) {
		$decimals = ( floor( $amount ) === $amount ) ? 0 : 2;
	}
	return cw_biz( 'currency_symbol' ) . number_format_i18n( $amount, $decimals );
}

/** A post's terms as plain names. */
function cw_term_names( $post_id, $taxonomy ) {
	$terms = get_the_terms( $post_id, $taxonomy );
	if ( ! $terms || is_wp_error( $terms ) ) {
		return array();
	}
	return wp_list_pluck( $terms, 'name' );
}

/** First term slug, used for filtering. */
function cw_term_slugs( $post_id, $taxonomy ) {
	$terms = get_the_terms( $post_id, $taxonomy );
	if ( ! $terms || is_wp_error( $terms ) ) {
		return array();
	}
	return wp_list_pluck( $terms, 'slug' );
}

/** The current post ID inside a dynamic block (works in templates, queries and the editor preview). */
function cw_block_post_id( $block = null ) {
	if ( $block && ! empty( $block->context['postId'] ) ) {
		return (int) $block->context['postId'];
	}
	// Editor preview: the post being previewed; it is only read, never saved.
	if ( isset( $_GET['post_id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return absint( $_GET['post_id'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}
	return (int) get_the_ID();
}

/** Clean list from a textarea (one item per line). */
function cw_lines( $text ) {
	return array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) $text ) ) ) );
}

/** Today's date in the site's time zone. */
function cw_today() {
	return wp_date( 'Y-m-d' );
}

/** Pattern file rendered to block markup (used by setup to build pages). */
function cw_pattern_markup( $slug ) {
	$file = CW_DIR . '/patterns/' . $slug . '.php';
	if ( ! file_exists( $file ) ) {
		return '';
	}
	ob_start();
	include $file;
	$html = ob_get_clean();
	$html = preg_replace( '#^\s*<\?php.*?\?>#s', '', $html );
	return trim( $html );
}

/** Visitor IP, hashed, for gentle spam limits. Never stored in full. */
function cw_visitor_key() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	return substr( wp_hash( $ip ), 0, 20 );
}
