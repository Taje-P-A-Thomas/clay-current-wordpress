<?php
/**
 * The theme's own shop engine: delivery prices (set under Business details) and the bag,
 * priced on the server.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- Delivery prices (set under Business details) ---------- */

add_filter(
	'cw_biz_defaults',
	function ( $d ) {
		return array_merge(
			$d,
			array(
				'free_over'     => 15000,
				'rate_kingston' => 900,
				'rate_island'   => 1800,
			)
		);
	}
);
add_filter(
	'cw_biz_fields',
	function ( $f ) {
		$f['free_over']     = array( 'Free delivery on orders over', 'number', 'Set to 0 to turn free delivery off.' );
		$f['rate_kingston'] = array( 'Delivery in Kingston and St. Andrew', 'number', '' );
		$f['rate_island']   = array( 'Island-wide delivery', 'number', '' );
		return $f;
	}
);

function clay_free_over() {
	return (float) cw_biz( 'free_over' );
}

function clay_rate( $method ) {
	if ( 'pickup' === $method ) {
		return 0;
	}
	return (float) cw_biz( 'kingston' === $method ? 'rate_kingston' : 'rate_island' );
}


/* ---------- The bag, priced on the server ---------- */

/**
 * Price a cart. Items are array( id, variant, qty ). Prices and stock come from the database,
 * never from the browser.
 */
function clay_quote( $items, $delivery = '' ) {
	$lines  = array();
	$errors = array();
	$merged = array();
	foreach ( (array) $items as $it ) {
		if ( ! is_array( $it ) ) {
			continue;
		}
		$pid = isset( $it['id'] ) ? absint( $it['id'] ) : 0;
		$var = isset( $it['variant'] ) ? sanitize_title( $it['variant'] ) : '';
		$qty = isset( $it['qty'] ) ? max( 0, min( 99, (int) $it['qty'] ) ) : 0;
		if ( ! $pid || ! $qty ) {
			continue;
		}
		$key            = $pid . ':' . $var;
		$merged[ $key ] = ( isset( $merged[ $key ] ) ? $merged[ $key ] : 0 ) + $qty;
	}
	$subtotal = 0;
	$count    = 0;
	foreach ( $merged as $key => $qty ) {
		list( $pid, $var ) = explode( ':', $key, 2 );
		$p                 = get_post( (int) $pid );
		if ( ! $p || 'clay_product' !== $p->post_type || 'publish' !== $p->post_status ) {
			$errors[] = 'An item in your bag is no longer available and was removed.';
			continue;
		}
		$variants = clay_variants( $p->ID );
		if ( ! isset( $variants[ $var ] ) ) {
			$var = array_key_first( $variants );
		}
		$v    = $variants[ $var ];
		$note = '';
		if ( $v['stock'] < 1 ) {
			$errors[] = sprintf( '%s in %s has just sold out.', $p->post_title, $v['name'] );
			$qty      = 0;
			$note     = 'Sold out';
		} elseif ( $qty > $v['stock'] ) {
			$errors[] = sprintf( 'Only %d of %s in %s left, so we changed the quantity.', $v['stock'], $p->post_title, $v['name'] );
			$qty      = $v['stock'];
			$note     = 'Only ' . $v['stock'] . ' left';
		} elseif ( $v['stock'] <= 3 ) {
			$note = 'Only ' . $v['stock'] . ' left';
		}
		$price     = clay_price( $p->ID );
		$line      = $price * $qty;
		$subtotal += $line;
		$count    += $qty;
		$img       = clay_variant_image_id( $p->ID, $v );
		$lines[]   = array(
			'id'      => $p->ID,
			'variant' => $v['key'],
			'title'   => $p->post_title,
			'colour'  => 'standard' === $v['key'] ? '' : $v['name'],
			'qty'     => $qty,
			'max'     => $v['stock'],
			'price'   => $price,
			'was'     => clay_on_sale( $p->ID ) ? (float) cw_meta( $p->ID, 'price' ) : 0,
			'line'    => $line,
			'note'    => $note,
			'url'     => get_permalink( $p->ID ),
			'image'   => $img ? wp_get_attachment_image_url( $img, 'thumbnail' ) : '',
		);
	}
	$free     = clay_free_over();
	$is_free  = $free > 0 && $subtotal >= $free;
	$shipping = null;
	if ( $delivery && isset( clay_deliveries()[ $delivery ] ) ) {
		$shipping = $is_free ? 0 : clay_rate( $delivery );
	}
	return array(
		'lines'     => $lines,
		'count'     => $count,
		'subtotal'  => $subtotal,
		'shipping'  => $shipping,
		'total'     => $subtotal + ( null === $shipping ? 0 : $shipping ),
		'free_over' => $free,
		'free_left' => $free > 0 ? max( 0, $free - $subtotal ) : 0,
		'is_free'   => $is_free,
		'errors'    => array_values( array_unique( $errors ) ),
		'currency'  => cw_biz( 'currency_symbol' ),
	);
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'clay/v1',
			'/cart',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => function ( WP_REST_Request $r ) {
					$items    = $r->get_param( 'items' );
					$delivery = sanitize_key( (string) $r->get_param( 'delivery' ) );
					return clay_quote( is_array( $items ) ? array_slice( $items, 0, 50 ) : array(), $delivery );
				},
			)
		);
	}
);
