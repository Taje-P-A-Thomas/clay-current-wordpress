<?php
/**
 * Status check: every saved booking, order or message gets a short reference (for example
 * LUM-128). Visitors can enter that reference with the email they used to see where it stands,
 * and the dashboard colours each status the same way.
 *
 * Colours follow one rule everywhere: green means done or confirmed, amber means waiting on
 * someone, grey means closed. Red is kept for real errors only.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The reference shown to visitors for a saved entry, for example LUM-128. */
function cw_ref_for( $post_id ) {
	return strtoupper( CW_PFX ) . '-' . (int) $post_id;
}

/** The reference a visitor knows an entry by: its shop order number if it has one. */
function cw_entry_ref( $post_id ) {
	$order_no = get_post_meta( $post_id, '_cw_order_no', true );
	return $order_no ? (string) $order_no : cw_ref_for( $post_id );
}

/**
 * The entry ID inside a reference, or 0. Accepts "LUM-128", "lum 128", "#128" or "128".
 * A reference with another site's prefix is refused.
 */
function cw_ref_to_id( $ref ) {
	$ref = strtoupper( trim( (string) $ref ) );
	if ( ! preg_match( '/^(?:([A-Z]+)[\s\-]*|#)?(\d{1,9})$/', $ref, $m ) ) {
		return 0;
	}
	if ( '' !== $m[1] && strtoupper( CW_PFX ) !== $m[1] ) {
		return 0;
	}
	return (int) $m[2];
}

/**
 * How a status should look: 'success' (green), 'pending' (amber) or 'neutral' (grey).
 * A form can set its own with a 'tones' list (status key => tone).
 */
function cw_status_tone( $status, $form = null ) {
	if ( is_array( $form ) && ! empty( $form['tones'][ $status ] ) ) {
		return $form['tones'][ $status ];
	}
	$success = array( 'confirmed', 'done', 'replied', 'paid', 'shipped', 'booked', 'seated', 'valued', 'listed' );
	$pending = array( 'new', 'held', 'quoted', 'packed', 'requested' );
	if ( in_array( $status, $success, true ) ) {
		return 'success';
	}
	return in_array( $status, $pending, true ) ? 'pending' : 'neutral';
}

/** Background and text colours for a status pill in the dashboard (AA contrast). */
function cw_status_pill_style( $tone ) {
	$colours = array(
		'success' => 'background:#d1e7dd;color:#0f5132',
		'pending' => 'background:#fff3cd;color:#664d03',
		'neutral' => 'background:#e9ecef;color:#41464b',
	);
	return 'display:inline-block;padding:2px 8px;border-radius:99px;font-weight:600;' . ( isset( $colours[ $tone ] ) ? $colours[ $tone ] : $colours['neutral'] );
}

/** The registered form whose list holds this post type, or null. */
function cw_form_for_post_type( $post_type ) {
	foreach ( $GLOBALS['cw_forms'] as $form ) {
		if ( $form['post_type'] === $post_type ) {
			return $form;
		}
	}
	return null;
}

/** Find the entry for a reference (or a shop order number such as CC-1041). */
function cw_find_entry( $ref ) {
	$id = cw_ref_to_id( $ref );
	if ( $id ) {
		$post = get_post( $id );
		return $post && 'publish' === $post->post_status ? $post : null;
	}
	$ref = strtoupper( sanitize_text_field( $ref ) );
	if ( ! preg_match( '/^[A-Z]{1,6}-\d{1,9}$/', $ref ) ) {
		return null;
	}
	$found = get_posts(
		array(
			'post_type'   => wp_list_pluck( $GLOBALS['cw_forms'], 'post_type' ),
			'numberposts' => 1,
			'meta_key'    => '_cw_order_no', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'  => $ref, // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	return $found ? $found[0] : null;
}

/** When the booking is for, if the entry has a date. */
function cw_entry_when( $post_id ) {
	$saved = get_post_meta( $post_id, '_cw__when', true );
	if ( $saved ) {
		return (string) $saved;
	}
	$date = cw_entry( $post_id, 'date' );
	if ( ! $date ) {
		$date = cw_entry( $post_id, 'arrive' );
	}
	if ( ! $date || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
		return '';
	}
	$time  = cw_entry( $post_id, 'time' );
	$stamp = strtotime( $date . ( $time && preg_match( '/^\d{2}:\d{2}$/', $time ) ? ' ' . $time : '' ) );
	return $stamp ? gmdate( $time ? 'l j F, g:i A' : 'l j F Y', $stamp ) : '';
}

/**
 * Where visitors can check a status: the page that holds the contact form (CW_CHECK_PAGE is
 * its slug, set in functions.php). Falls back to the home page.
 */
function cw_status_check_url() {
	$page = defined( 'CW_CHECK_PAGE' ) ? get_page_by_path( CW_CHECK_PAGE ) : null;
	return $page ? get_permalink( $page ) . '#status-check' : home_url( '/' );
}

/** REST: POST {ref, email} returns where that entry stands. */
function cw_handle_status_check( WP_REST_Request $req ) {
	$limit_key = CW_PFX . '_chk_' . cw_visitor_key();
	$hits      = (int) get_transient( $limit_key );
	if ( $hits >= 10 ) {
		return new WP_Error( 'cw_slow_down', 'Too many checks from this connection. Please try again in a few minutes.', array( 'status' => 429 ) );
	}
	set_transient( $limit_key, $hits + 1, 10 * MINUTE_IN_SECONDS );

	$ref   = sanitize_text_field( (string) $req->get_param( 'ref' ) );
	$email = strtolower( trim( sanitize_email( (string) $req->get_param( 'email' ) ) ) );
	if ( '' === $ref || ! is_email( $email ) ) {
		return new WP_Error( 'cw_invalid', 'Enter your reference and the email you used.', array( 'status' => 400 ) );
	}
	$not_found = new WP_Error( 'cw_not_found', 'We couldn\'t find that reference with that email. Check both and try again, or contact us.', array( 'status' => 404 ) );

	$post = cw_find_entry( $ref );
	$form = $post ? cw_form_for_post_type( $post->post_type ) : null;
	if ( ! $form || ( isset( $form['lookup'] ) && ! $form['lookup'] ) ) {
		return $not_found;
	}
	$saved = strtolower( trim( (string) cw_entry( $post->ID, 'email' ) ) );
	if ( '' === $saved || ! hash_equals( $saved, $email ) ) {
		return $not_found;
	}
	$status = get_post_meta( $post->ID, '_cw_status', true );
	$status = $status ? $status : 'new';
	return array(
		'ok'       => true,
		'ref'      => cw_entry_ref( $post->ID ),
		'kind'     => $form['singular'],
		'status'   => isset( $form['statuses'][ $status ] ) ? $form['statuses'][ $status ] : ucfirst( $status ),
		'tone'     => cw_status_tone( $status, $form ),
		'when'     => cw_entry_when( $post->ID ),
		'received' => get_the_date( 'j M Y', $post ),
	);
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			CW_PFX . '/v1',
			'/check',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => 'cw_handle_status_check',
			)
		);
	}
);

/** The "check a booking" panel shown under the contact form. */
function cw_status_check_panel() {
	$html  = '<details class="cw-check" id="status-check"><summary>Already sent us something? Check its status</summary>';
	$html .= '<form class="cw-form cw-check__form" data-cw-check novalidate>';
	$html .= cw_input(
		'ref',
		'Your reference',
		array(
			'required'    => true,
			'placeholder' => strtoupper( CW_PFX ) . '-123',
		)
	);
	$html .= cw_input(
		'email',
		'Email you used',
		array(
			'type'         => 'email',
			'required'     => true,
			'autocomplete' => 'email',
		)
	);
	$html .= '<div class="cw-form__foot"><button class="cw-btn cw-btn--ghost" type="submit">Check status</button><p class="cw-form__fine">Your reference is in your confirmation email.</p></div>';
	$html .= '<div class="cw-check__result" aria-live="polite"></div></form></details>';
	return $html;
}
