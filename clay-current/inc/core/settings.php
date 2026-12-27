<?php
/**
 * Business details: phone, email, address, opening hours and social links, edited in one place
 * (Dashboard → Business details) and shown wherever the site needs them.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cw_days() {
	return array(
		'mon' => __( 'Monday' ),
		'tue' => __( 'Tuesday' ),
		'wed' => __( 'Wednesday' ),
		'thu' => __( 'Thursday' ),
		'fri' => __( 'Friday' ),
		'sat' => __( 'Saturday' ),
		'sun' => __( 'Sunday' ),
	);
}

/** Every business setting with its default. Sites fill these in through the cw_biz_defaults filter. */
function cw_biz_defaults() {
	$hours = array();
	foreach ( array_keys( cw_days() ) as $d ) {
		$hours[ $d ] = array(
			'open'   => '09:00',
			'close'  => '17:00',
			'closed' => in_array( $d, array( 'sat', 'sun' ), true ),
		);
	}
	return apply_filters(
		'cw_biz_defaults',
		array(
			'name'            => get_bloginfo( 'name' ),
			'phone'           => '',
			'whatsapp'        => '',
			'email'           => '',
			'notify_email'    => '',
			'address'         => '',
			'city'            => '',
			'country'         => 'Jamaica',
			'map_url'         => '',
			'currency_symbol' => '$',
			'currency_code'   => 'USD',
			'instagram'       => '',
			'facebook'        => '',
			'tiktok'          => '',
			'hours'           => $hours,
			'hours_note'      => '',
		)
	);
}

/** One business setting. */
function cw_biz( $key ) {
	static $cache = null;
	if ( null === $cache ) {
		$saved = get_option( CW_PFX . '_biz', array() );
		$cache = wp_parse_args( is_array( $saved ) ? $saved : array(), cw_biz_defaults() );
	}
	if ( 'reset' === $key ) {
		$cache = null;
		return null;
	}
	return isset( $cache[ $key ] ) ? $cache[ $key ] : '';
}

/** Where form notifications go. */
function cw_notify_email() {
	$to = cw_biz( 'notify_email' );
	return is_email( $to ) ? $to : get_option( 'admin_email' );
}

/** Hours for one day as "open–close" text, or false when closed. */
function cw_hours_for( $day ) {
	$hours = cw_biz( 'hours' );
	if ( empty( $hours[ $day ] ) || ! empty( $hours[ $day ]['closed'] ) ) {
		return false;
	}
	return $hours[ $day ];
}

function cw_time_label( $hhmm ) {
	$t = DateTime::createFromFormat( 'H:i', $hhmm );
	return $t ? $t->format( 'g:i A' ) : $hhmm;
}

/** Is the business open right now (site time zone)? */
function cw_is_open_now() {
	$day   = strtolower( wp_date( 'D' ) );
	$hours = cw_hours_for( $day );
	if ( ! $hours ) {
		return false;
	}
	$now = wp_date( 'H:i' );
	if ( $hours['close'] <= $hours['open'] ) { // Past midnight.
		return $now >= $hours['open'] || $now < $hours['close'];
	}
	return $now >= $hours['open'] && $now < $hours['close'];
}

/** Opening hours with matching days grouped ("Tue – Thu  5:00 PM – 11:00 PM"). */
function cw_hours_grouped() {
	$days   = cw_days();
	$groups = array();
	foreach ( $days as $key => $label ) {
		$h    = cw_hours_for( $key );
		$text = $h ? cw_time_label( $h['open'] ) . ' – ' . cw_time_label( $h['close'] ) : __( 'Closed', 'default' );
		$last = count( $groups ) - 1;
		if ( $last >= 0 && $groups[ $last ]['text'] === $text ) {
			$groups[ $last ]['to'] = $label;
		} else {
			$groups[] = array(
				'from' => $label,
				'to'   => '',
				'text' => $text,
			);
		}
	}
	return $groups;
}

add_action(
	'admin_init',
	function () {
		register_setting( CW_PFX . '_biz_group', CW_PFX . '_biz', array( 'sanitize_callback' => 'cw_biz_sanitize' ) );
	}
);

function cw_biz_sanitize( $in ) {
	$out      = array();
	$defaults = cw_biz_defaults();
	foreach ( $defaults as $key => $default ) {
		if ( 'hours' === $key ) {
			continue;
		}
		$value = isset( $in[ $key ] ) ? wp_unslash( $in[ $key ] ) : '';
		if ( in_array( $key, array( 'email', 'notify_email' ), true ) ) {
			$out[ $key ] = sanitize_email( $value );
		} elseif ( in_array( $key, array( 'map_url', 'instagram', 'facebook', 'tiktok' ), true ) ) {
			$out[ $key ] = esc_url_raw( $value );
		} elseif ( 'whatsapp' === $key ) {
			$out[ $key ] = preg_replace( '/\D/', '', $value );
		} else {
			$out[ $key ] = sanitize_text_field( $value );
		}
	}
	$out['hours'] = array();
	foreach ( array_keys( cw_days() ) as $d ) {
		$row                = isset( $in['hours'][ $d ] ) ? $in['hours'][ $d ] : array();
		$clean              = function ( $t ) {
			return preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', (string) $t ) ? $t : '';
		};
		$open               = $clean( isset( $row['open'] ) ? $row['open'] : '' );
		$close              = $clean( isset( $row['close'] ) ? $row['close'] : '' );
		$out['hours'][ $d ] = array(
			'open'   => $open ? $open : '09:00',
			'close'  => $close ? $close : '17:00',
			'closed' => ! empty( $row['closed'] ),
		);
	}
	cw_biz( 'reset' );
	return $out;
}

add_action(
	'admin_menu',
	function () {
		add_menu_page( __( 'Business details', 'default' ), __( 'Business details', 'default' ), 'manage_options', CW_PFX . '-business', 'cw_biz_page', 'dashicons-store', 3 );
	}
);

function cw_biz_page() {
	$opt         = CW_PFX . '_biz';
	$text_fields = apply_filters(
		'cw_biz_fields',
		array(
			'name'            => array( 'Business name', 'text', 'Shown in the footer, emails and search results.' ),
			'phone'           => array( 'Phone', 'text', '' ),
			'whatsapp'        => array( 'WhatsApp number', 'text', 'Digits with country code, e.g. 18765550142. Leave empty to hide WhatsApp buttons.' ),
			'email'           => array( 'Public email', 'email', '' ),
			'notify_email'    => array( 'Send form messages to', 'email', 'Bookings, orders and messages are emailed here. Empty = the admin email in Settings → General.' ),
			'address'         => array( 'Street address', 'text', '' ),
			'city'            => array( 'Town / city', 'text', '' ),
			'country'         => array( 'Country', 'text', '' ),
			'map_url'         => array( 'Map link', 'url', 'A Google Maps link for the "Get directions" button.' ),
			'currency_symbol' => array( 'Currency symbol', 'text', 'Shown before prices, e.g. $ or J$.' ),
			'currency_code'   => array( 'Currency code', 'text', 'Three letters, e.g. USD or JMD (used for search engines).' ),
			'instagram'       => array( 'Instagram link', 'url', '' ),
			'facebook'        => array( 'Facebook link', 'url', '' ),
			'tiktok'          => array( 'TikTok link', 'url', '' ),
			'hours_note'      => array( 'Note under opening hours', 'text', 'Optional, e.g. "Kitchen closes 30 minutes before."' ),
		)
	);
	echo '<div class="wrap"><h1>' . esc_html__( 'Business details', 'default' ) . '</h1>';
	echo '<p>' . esc_html__( 'Change these once and the header, footer, contact page, forms and search-engine details all update.', 'default' ) . '</p>';
	echo '<form method="post" action="options.php">';
	settings_fields( CW_PFX . '_biz_group' );
	echo '<table class="form-table" role="presentation">';
	foreach ( $text_fields as $key => $f ) {
		echo '<tr><th scope="row"><label for="cw-' . esc_attr( $key ) . '">' . esc_html( $f[0] ) . '</label></th><td>';
		echo '<input class="regular-text" type="' . esc_attr( $f[1] ) . '" id="cw-' . esc_attr( $key ) . '" name="' . esc_attr( $opt . '[' . $key . ']' ) . '" value="' . esc_attr( cw_biz( $key ) ) . '">';
		if ( $f[2] ) {
			echo '<p class="description">' . esc_html( $f[2] ) . '</p>';
		}
		echo '</td></tr>';
	}
	echo '<tr><th scope="row">' . esc_html__( 'Opening hours', 'default' ) . '</th><td><table>';
	$hours = cw_biz( 'hours' );
	foreach ( cw_days() as $d => $label ) {
		$h = isset( $hours[ $d ] ) ? $hours[ $d ] : array(
			'open'   => '09:00',
			'close'  => '17:00',
			'closed' => false,
		);
		$n = $opt . '[hours][' . $d . ']';
		echo '<tr><td style="padding:4px 12px 4px 0">' . esc_html( $label ) . '</td>';
		echo '<td style="padding:4px"><input type="time" name="' . esc_attr( $n ) . '[open]" value="' . esc_attr( $h['open'] ) . '"> – <input type="time" name="' . esc_attr( $n ) . '[close]" value="' . esc_attr( $h['close'] ) . '"></td>';
		echo '<td style="padding:4px"><label><input type="checkbox" name="' . esc_attr( $n ) . '[closed]" value="1" ' . checked( ! empty( $h['closed'] ), true, false ) . '> ' . esc_html__( 'Closed', 'default' ) . '</label></td></tr>';
	}
	echo '</table><p class="description">' . esc_html__( 'Times follow the time zone in Settings → General. A closing time earlier than the opening time means after midnight.', 'default' ) . '</p></td></tr>';
	echo '</table>';
	submit_button();
	echo '</form></div>';
}

/** Social links as icons. */
function cw_social_links() {
	$out = '';
	foreach ( array( 'instagram', 'facebook', 'tiktok' ) as $net ) {
		$url = cw_biz( $net );
		if ( $url ) {
			$out .= '<a class="cw-social__link" href="' . esc_url( $url ) . '" aria-label="' . esc_attr( ucfirst( $net ) ) . '" rel="noopener">' . cw_icon( $net, 18 ) . '</a>';
		}
	}
	return $out ? '<div class="cw-social">' . $out . '</div>' : '';
}

function cw_whatsapp_url( $message = '' ) {
	$num = cw_biz( 'whatsapp' );
	if ( ! $num ) {
		return '';
	}
	return 'https://wa.me/' . rawurlencode( $num ) . ( $message ? '?text=' . rawurlencode( $message ) : '' );
}

/** Output for the "Business info" block. */
function cw_render_business_info( $attrs ) {
	$show = isset( $attrs['show'] ) ? $attrs['show'] : 'contact';
	$cls  = 'cw-biz cw-biz--' . sanitize_html_class( $show ) . ( empty( $attrs['className'] ) ? '' : ' ' . esc_attr( $attrs['className'] ) );
	$html = '';
	switch ( $show ) {
		case 'hours':
			$html .= '<dl class="cw-hours">';
			foreach ( cw_hours_grouped() as $g ) {
				$days  = $g['to'] ? $g['from'] . ' – ' . $g['to'] : $g['from'];
				$html .= '<div class="cw-hours__row"><dt>' . esc_html( $days ) . '</dt><dd>' . esc_html( $g['text'] ) . '</dd></div>';
			}
			$html .= '</dl>';
			if ( cw_biz( 'hours_note' ) ) {
				$html .= '<p class="cw-hours__note">' . esc_html( cw_biz( 'hours_note' ) ) . '</p>';
			}
			break;
		case 'open-now':
			$open  = cw_is_open_now();
			$html .= '<span class="cw-open ' . ( $open ? 'is-open' : 'is-closed' ) . '"><i></i>' . ( $open ? esc_html__( 'Open now', 'default' ) : esc_html__( 'Closed now', 'default' ) ) . '</span>';
			break;
		case 'socials':
			$html .= cw_social_links();
			break;
		case 'address':
			$html .= '<p class="cw-biz__address">' . esc_html( trim( cw_biz( 'address' ) . ', ' . cw_biz( 'city' ) . ', ' . cw_biz( 'country' ), ', ' ) ) . '</p>';
			break;
		case 'whatsapp':
			$url = cw_whatsapp_url( isset( $attrs['label'] ) ? '' : '' );
			if ( $url ) {
				$html .= '<a class="cw-btn cw-btn--whatsapp" href="' . esc_url( $url ) . '" rel="noopener">' . cw_icon( 'whatsapp', 18 ) . '<span>' . esc_html__( 'Chat on WhatsApp', 'default' ) . '</span></a>';
			}
			break;
		default: // contact
			$items = array();
			if ( cw_biz( 'phone' ) ) {
				$items[] = '<li>' . cw_icon( 'phone', 18 ) . '<a href="tel:' . esc_attr( preg_replace( '/[^\d+]/', '', cw_biz( 'phone' ) ) ) . '">' . esc_html( cw_biz( 'phone' ) ) . '</a></li>';
			}
			if ( cw_biz( 'email' ) ) {
				$items[] = '<li>' . cw_icon( 'mail', 18 ) . '<a href="mailto:' . esc_attr( antispambot( cw_biz( 'email' ) ) ) . '">' . esc_html( antispambot( cw_biz( 'email' ) ) ) . '</a></li>';
			}
			if ( cw_biz( 'address' ) || cw_biz( 'city' ) ) {
				$addr    = esc_html( trim( cw_biz( 'address' ) . ', ' . cw_biz( 'city' ), ', ' ) );
				$items[] = '<li>' . cw_icon( 'pin', 18 ) . ( cw_biz( 'map_url' ) ? '<a href="' . esc_url( cw_biz( 'map_url' ) ) . '" rel="noopener">' . $addr . '</a>' : '<span>' . $addr . '</span>' ) . '</li>';
			}
			$html .= '<ul class="cw-contact">' . implode( '', $items ) . '</ul>';
	}
	return '<div class="' . esc_attr( $cls ) . '">' . $html . '</div>';
}
