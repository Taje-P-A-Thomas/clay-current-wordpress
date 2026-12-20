<?php
/**
 * The theme's own shop engine, used when WooCommerce isn't active: products with colour
 * options and stock, a bag that the site prices, and a checkout that saves orders.
 * inc/store-woo.php does the same jobs with WooCommerce underneath.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function clay_post_type() {
	return 'clay_product';
}

function clay_cat_tax() {
	return 'clay_cat';
}

function clay_hidden_cat_ids() {
	return array();
}

/** The bag lives in the browser, so the page starts at 0 and the script fills it in. */
function clay_bag_count() {
	return 0;
}

function clay_shop_url() {
	$page = get_page_by_path( 'shop' );
	return $page ? get_permalink( $page ) : home_url( '/shop/' );
}

function clay_checkout_url() {
	$page = get_page_by_path( 'checkout' );
	return $page ? get_permalink( $page ) : home_url( '/checkout/' );
}

add_action( 'init', function () {
	register_post_type( 'clay_product', array(
		'labels'        => array( 'name' => 'Products', 'singular_name' => 'Product', 'add_new_item' => 'Add a product', 'edit_item' => 'Edit product', 'all_items' => 'All products', 'menu_name' => 'Products', 'view_item' => 'View product' ),
		'public'        => true,
		'show_in_rest'  => true,
		'has_archive'   => false,
		'rewrite'       => array( 'slug' => 'product', 'with_front' => false ),
		'menu_icon'     => 'dashicons-cart',
		'menu_position' => 5,
		'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes' ),
	) );
	register_taxonomy( 'clay_cat', 'clay_product', array(
		'labels'            => array( 'name' => 'Product categories', 'singular_name' => 'Product category', 'add_new_item' => 'Add a category', 'menu_name' => 'Categories' ),
		'hierarchical'      => true,
		'public'            => true,
		'show_in_rest'      => true,
		'show_admin_column' => true,
		'rewrite'           => array( 'slug' => 'collection' ),
	) );
} );

cw_field_box( 'clay_product', 'Price and options', array(
	'price'      => array( 'label' => 'Price', 'type' => 'number', 'step' => '0.01', 'help' => 'Without the currency sign.' ),
	'sale_price' => array( 'label' => 'Sale price (optional)', 'type' => 'number', 'step' => '0.01', 'help' => 'Leave empty when it isn\'t on sale.' ),
	'badge'      => array( 'label' => 'Label', 'type' => 'select', 'options' => array( '' => 'None', 'new' => 'New', 'bestseller' => 'Bestseller', 'limited' => 'Small batch' ) ),
	'featured'   => array( 'label' => 'Feature on the home page', 'type' => 'toggle' ),
	'variants'   => array( 'label' => 'Colours and stock', 'type' => 'lines', 'help' => 'One colour per line: Colour | stock | image ID. For example "Sage | 12 | 345". Stock goes down by itself when orders come in. Image ID is optional (find it in the Media Library).' ),
	'details'    => array( 'label' => 'Details', 'type' => 'lines', 'help' => 'One per line, for example "Holds: 350 ml".' ),
	'care'       => array( 'label' => 'Care', 'type' => 'textarea' ),
) );

/** A product's colour options: key, name, stock and image. */
function clay_variants( $id ) {
	$out = array();
	foreach ( cw_lines( cw_meta( $id, 'variants' ) ) as $line ) {
		$parts = array_map( 'trim', explode( '|', $line ) );
		$name  = $parts[0];
		if ( '' === $name ) {
			continue;
		}
		$key         = sanitize_title( $name );
		$out[ $key ] = array(
			'key'   => $key,
			'name'  => $name,
			'stock' => isset( $parts[1] ) && '' !== $parts[1] ? max( 0, (int) $parts[1] ) : 99,
			'image' => isset( $parts[2] ) ? absint( $parts[2] ) : 0,
			'vid'   => 0,
		);
	}
	if ( ! $out ) {
		$out['standard'] = array( 'key' => 'standard', 'name' => 'Standard', 'stock' => 99, 'image' => 0, 'vid' => 0 );
	}
	return $out;
}

function clay_save_variants( $id, $variants ) {
	$lines = array();
	foreach ( $variants as $v ) {
		$lines[] = $v['name'] . ' | ' . (int) $v['stock'] . ( $v['image'] ? ' | ' . (int) $v['image'] : '' );
	}
	update_post_meta( $id, '_cw_variants', implode( "\n", $lines ) );
}


/** The full price, before any sale. */
function clay_regular( $id ) {
	return (float) cw_meta( $id, 'price', 0 );
}

function clay_price( $id ) {
	$sale = cw_meta( $id, 'sale_price' );
	$base = (float) cw_meta( $id, 'price', 0 );
	return ( '' !== $sale && (float) $sale > 0 && (float) $sale < $base ) ? (float) $sale : $base;
}

function clay_is_featured( $id ) {
	return (bool) cw_meta( $id, 'featured' );
}

/** Photos for the product page: the main photo first, then the gallery. */
function clay_gallery_ids( $id ) {
	return cw_gallery_ids( $id );
}

add_action( 'save_post_clay_product', function ( $id ) {
	if ( has_post_thumbnail( $id ) ) {
		return;
	}
	foreach ( clay_variants( $id ) as $v ) {
		if ( $v['image'] ) {
			set_post_thumbnail( $id, $v['image'] );
			return;
		}
	}
}, 20 );

add_filter( 'manage_clay_product_posts_columns', function ( $c ) {
	$new = array();
	foreach ( $c as $k => $v ) {
		if ( 'title' === $k ) {
			$new['clay_thumb'] = '';
		}
		$new[ $k ] = $v;
		if ( 'title' === $k ) {
			$new['clay_price'] = 'Price';
			$new['clay_stock'] = 'Stock';
		}
	}
	return $new;
} );
add_action( 'manage_clay_product_posts_custom_column', function ( $col, $id ) {
	if ( 'clay_thumb' === $col ) {
		echo get_the_post_thumbnail( $id, array( 48, 48 ), array( 'style' => 'border-radius:4px' ) ); // phpcs:ignore
	} elseif ( 'clay_price' === $col ) {
		echo clay_price_html( $id ); // phpcs:ignore
	} elseif ( 'clay_stock' === $col ) {
		$bits = array();
		foreach ( clay_variants( $id ) as $v ) {
			$bits[] = '<span style="color:' . ( $v['stock'] ? ( $v['stock'] <= 3 ? '#b45309' : 'inherit' ) : '#b42318' ) . '">' . esc_html( $v['name'] . ': ' . $v['stock'] ) . '</span>';
		}
		echo implode( '<br>', $bits ); // phpcs:ignore
	}
}, 10, 2 );
add_action( 'admin_head', function () {
	echo '<style>.column-clay_thumb{width:56px}.column-clay_stock{width:160px}</style>';
} );

/* ---------- Delivery prices (set under Business details) ---------- */

add_filter( 'cw_biz_defaults', function ( $d ) {
	return array_merge( $d, array( 'free_over' => 15000, 'rate_kingston' => 900, 'rate_island' => 1800 ) );
} );
add_filter( 'cw_biz_fields', function ( $f ) {
	$f['free_over']     = array( 'Free delivery on orders over', 'number', 'Set to 0 to turn free delivery off.' );
	$f['rate_kingston'] = array( 'Delivery in Kingston and St. Andrew', 'number', '' );
	$f['rate_island']   = array( 'Island-wide delivery', 'number', '' );
	return $f;
} );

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
		$p = get_post( (int) $pid );
		if ( ! $p || 'clay_product' !== $p->post_type || 'publish' !== $p->post_status ) {
			$errors[] = 'An item in your bag is no longer available and was removed.';
			continue;
		}
		$variants = clay_variants( $p->ID );
		if ( ! isset( $variants[ $var ] ) ) {
			$var = array_key_first( $variants );
		}
		$v     = $variants[ $var ];
		$note  = '';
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

add_action( 'rest_api_init', function () {
	register_rest_route( 'clay/v1', '/cart', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => function ( WP_REST_Request $r ) {
			$items    = $r->get_param( 'items' );
			$delivery = sanitize_key( (string) $r->get_param( 'delivery' ) );
			return clay_quote( is_array( $items ) ? array_slice( $items, 0, 50 ) : array(), $delivery );
		},
	) );
} );


/* ---------- Checkout and orders ---------- */

function clay_next_order_no() {
	$n = (int) get_option( 'clay_order_seq', 1040 ) + 1;
	update_option( 'clay_order_seq', $n, false );
	return 'CC-' . $n;
}

cw_register_form( 'order', array(
	'post_type' => 'clay_order',
	'label'     => 'Orders',
	'singular'  => 'Order',
	'icon'      => 'dashicons-clipboard',
	'statuses'  => array( 'new' => 'Awaiting payment', 'paid' => 'Paid', 'packed' => 'Packed', 'shipped' => 'Shipped', 'done' => 'Delivered', 'cancelled' => 'Cancelled' ),
	'columns'   => array( 'total', 'delivery', 'phone' ),
	'fields'    => array(
		'order_no' => array( 'label' => 'Order', 'type' => 'computed' ),
		'name'     => array( 'label' => 'Name', 'required' => true, 'error' => 'Please tell us your name.' ),
		'email'    => array( 'label' => 'Email', 'type' => 'email', 'required' => true, 'error' => 'We send your receipt here.' ),
		'phone'    => array( 'label' => 'Phone', 'required' => true, 'error' => 'For the courier, on delivery day.' ),
		'delivery' => array( 'label' => 'Delivery', 'type' => 'select', 'required' => true, 'options' => clay_deliveries() ),
		'address'  => array( 'label' => 'Address' ),
		'parish'   => array( 'label' => 'Parish' ),
		'payment'  => array( 'label' => 'Payment', 'type' => 'select', 'required' => true, 'options' => array( 'transfer' => 'Bank transfer', 'card' => 'Card payment link', 'cod' => 'Cash on delivery' ) ),
		'notes'    => array( 'label' => 'Notes', 'type' => 'textarea' ),
		'items'    => array( 'label' => 'Items', 'type' => 'items', 'required' => true, 'error' => 'Your bag is empty.' ),
		'subtotal' => array( 'label' => 'Subtotal', 'type' => 'computed' ),
		'shipping' => array( 'label' => 'Delivery charge', 'type' => 'computed' ),
		'total'    => array( 'label' => 'Total', 'type' => 'computed' ),
	),
	'validate'  => function ( $d ) {
		if ( 'pickup' !== $d['delivery'] ) {
			$errs = array();
			if ( '' === trim( (string) $d['address'] ) ) {
				$errs['address'] = 'Where should we deliver?';
			}
			if ( '' === trim( (string) $d['parish'] ) ) {
				$errs['parish'] = 'Choose a parish.';
			}
			if ( 'kingston' === $d['delivery'] && $d['parish'] && ! in_array( $d['parish'], array( 'Kingston', 'St. Andrew' ), true ) ) {
				$errs['delivery'] = 'The Kingston courier covers Kingston and St. Andrew. Choose island-wide delivery instead.';
			}
			if ( $errs ) {
				return new WP_Error( 'clay_address', 'Please check your delivery details.', array( 'fields' => $errs ) );
			}
		}
		if ( 'cod' === $d['payment'] && 'island' === $d['delivery'] ) {
			return new WP_Error( 'clay_cod', 'Cash on delivery is only available in Kingston and St. Andrew or at the studio.', array( 'fields' => array( 'payment' => 'Choose bank transfer or a card link for island-wide delivery.' ) ) );
		}
		$q = clay_quote( $d['items'], $d['delivery'] );
		if ( $q['errors'] ) {
			return new WP_Error( 'clay_stock', implode( ' ', $q['errors'] ) . ' Please review your bag and place the order again.', array( 'fields' => array() ) );
		}
		if ( ! $q['lines'] ) {
			return new WP_Error( 'clay_empty', 'Your bag is empty.', array( 'fields' => array() ) );
		}
		// Take the pieces out of stock now, so two people can't buy the last one.
		foreach ( $q['lines'] as $l ) {
			$vars = clay_variants( $l['id'] );
			$vars[ $l['variant'] ]['stock'] = max( 0, $vars[ $l['variant'] ]['stock'] - $l['qty'] );
			clay_save_variants( $l['id'], $vars );
		}
		$rows = array();
		foreach ( $q['lines'] as $l ) {
			$rows[] = $l['qty'] . ' × ' . $l['title'] . ( $l['colour'] ? ' (' . $l['colour'] . ')' : '' ) . ' — ' . cw_money( $l['line'] );
		}
		$rows[]         = '';
		$rows[]         = 'Subtotal: ' . cw_money( $q['subtotal'] );
		$rows[]         = 'Delivery: ' . ( $q['shipping'] ? cw_money( $q['shipping'] ) : 'Free' );
		$rows[]         = 'Total: ' . cw_money( $q['total'] );
		$d['order_no']  = clay_next_order_no();
		$d['subtotal']  = cw_money( $q['subtotal'] );
		$d['shipping']  = $q['shipping'] ? cw_money( $q['shipping'] ) : 'Free';
		$d['total']     = cw_money( $q['total'] );
		$d['delivery']  = clay_deliveries()[ $d['delivery'] ];
		$d['_summary']  = implode( "\n", $rows );
		$d['_lines']    = $q['lines'];
		return $d;
	},
	'title'     => function ( $d ) {
		return $d['order_no'] . ' · ' . $d['name'] . ' · ' . $d['total'];
	},
	'confirm'   => function ( $d ) {
		$pay = array(
			'transfer' => "To pay by bank transfer, use your order number {$d['order_no']} as the reference. We'll email our bank details within the hour.",
			'card'     => 'We\'ll email you a secure card payment link within the hour.',
			'cod'      => 'Please have the total ready in cash when your order arrives.',
		);
		return "Hi {$d['name']},\n\nThank you for your order! Here it is:\n\nOrder {$d['order_no']}\n{$d['_summary']}\n\nDelivery: {$d['delivery']}\n\n" . ( isset( $pay[ $d['payment'] ] ) ? $pay[ $d['payment'] ] : '' ) . "\n\nEvery piece is wrapped by hand in Kingston. Questions? Just reply to this email.\n\n" . cw_biz( 'name' );
	},
	'success'   => function ( $d ) {
		return sprintf( 'Thank you, %s! Order %s for %s is in. We\'ve emailed %s with the details and how to pay.', $d['name'], $d['order_no'], $d['total'], $d['email'] );
	},
) );

/* Order lines are kept so stock can go back on the shelf if the order is cancelled. */
add_action( 'cw_form_saved', function ( $key, $post_id, $data ) {
	if ( 'order' === $key && ! empty( $data['_lines'] ) ) {
		$keep = array();
		foreach ( $data['_lines'] as $l ) {
			$keep[] = array( 'id' => $l['id'], 'variant' => $l['variant'], 'qty' => $l['qty'] );
		}
		update_post_meta( $post_id, '_clay_lines', $keep );
	}
}, 10, 3 );

add_action( 'updated_post_meta', function ( $meta_id, $post_id, $key, $value ) {
	if ( '_cw_status' !== $key || 'clay_order' !== get_post_type( $post_id ) ) {
		return;
	}
	$restocked = get_post_meta( $post_id, '_clay_restocked', true );
	if ( 'cancelled' === $value && ! $restocked ) {
		clay_move_stock( $post_id, 1 );
		update_post_meta( $post_id, '_clay_restocked', 1 );
	} elseif ( 'cancelled' !== $value && $restocked ) {
		clay_move_stock( $post_id, -1 );
		delete_post_meta( $post_id, '_clay_restocked' );
	}
}, 10, 4 );

function clay_move_stock( $order_id, $dir ) {
	foreach ( (array) get_post_meta( $order_id, '_clay_lines', true ) as $l ) {
		if ( empty( $l['id'] ) ) {
			continue;
		}
		$vars = clay_variants( $l['id'] );
		if ( isset( $vars[ $l['variant'] ] ) ) {
			$vars[ $l['variant'] ]['stock'] = max( 0, $vars[ $l['variant'] ]['stock'] + $dir * (int) $l['qty'] );
			clay_save_variants( $l['id'], $vars );
		}
	}
}

function clay_parishes() {
	return array( 'Kingston', 'St. Andrew', 'St. Catherine', 'Clarendon', 'Manchester', 'St. Elizabeth', 'Westmoreland', 'Hanover', 'St. James', 'Trelawny', 'St. Ann', 'St. Mary', 'Portland', 'St. Thomas' );
}

cw_block( 'checkout', array(
	'title'       => 'Checkout',
	'description' => 'Order summary and checkout form. Orders appear under Orders in the dashboard.',
	'icon'        => 'bag',
	'align'       => array( 'wide' ),
	'default_align' => 'wide',
	'render'      => function () {
		$parishes = array( '' => 'Choose a parish' );
		foreach ( clay_parishes() as $pa ) {
			$parishes[ $pa ] = $pa;
		}
		$html  = '<div class="clay-checkout" data-clay-checkout>';
		$html .= '<form class="cw-form clay-checkout__form" data-cw-form="order" novalidate>';
		$html .= '<h2 class="clay-step cw-f--full"><span>1</span> Your details</h2>';
		$html .= cw_input( 'name', 'Full name', array( 'required' => true, 'autocomplete' => 'name', 'width' => 'full' ) );
		$html .= cw_input( 'email', 'Email', array( 'type' => 'email', 'required' => true, 'autocomplete' => 'email' ) );
		$html .= cw_input( 'phone', 'Phone', array( 'type' => 'tel', 'required' => true, 'autocomplete' => 'tel' ) );
		$html .= '<h2 class="clay-step cw-f--full"><span>2</span> Delivery</h2>';
		$html .= '<fieldset class="cw-f cw-f--full clay-options" data-field="delivery"><legend class="screen-reader-text">Delivery</legend>';
		$first = true;
		foreach ( clay_deliveries() as $k => $l ) {
			$parts = explode( ' (', $l, 2 );
			$html .= '<label class="clay-option"><input type="radio" name="delivery" value="' . esc_attr( $k ) . '"' . ( $first ? ' checked' : '' ) . '><span class="clay-option__text"><strong>' . esc_html( $parts[0] ) . '</strong><em>' . esc_html( isset( $parts[1] ) ? rtrim( $parts[1], ')' ) : '' ) . '</em></span><span class="clay-option__price" data-rate="' . esc_attr( clay_rate( $k ) ) . '">' . ( clay_rate( $k ) ? esc_html( cw_money( clay_rate( $k ) ) ) : 'Free' ) . '</span></label>';
			$first = false;
		}
		$html .= '<span class="cw-f__error" role="alert"></span></fieldset>';
		$html .= '<div class="clay-address cw-f--full" data-clay-address>';
		$html .= cw_input( 'address', 'Street address', array( 'autocomplete' => 'street-address', 'width' => 'full', 'placeholder' => 'House or apartment, street, district' ) );
		$html .= cw_input( 'parish', 'Parish', array( 'type' => 'select', 'options' => $parishes, 'value' => '' ) );
		$html .= '</div>';
		$html .= '<h2 class="clay-step cw-f--full"><span>3</span> Payment</h2>';
		$html .= '<fieldset class="cw-f cw-f--full clay-options" data-field="payment"><legend class="screen-reader-text">Payment</legend>';
		foreach ( array( 'transfer' => array( 'Bank transfer', 'We email our bank details. Your order ships once payment arrives.' ), 'card' => array( 'Card payment link', 'We email a secure link to pay by card.' ), 'cod' => array( 'Cash on delivery', 'Kingston, St. Andrew and studio pick-up only.' ) ) as $k => $l ) {
			$html .= '<label class="clay-option"><input type="radio" name="payment" value="' . esc_attr( $k ) . '"' . ( 'transfer' === $k ? ' checked' : '' ) . '><span class="clay-option__text"><strong>' . esc_html( $l[0] ) . '</strong><em>' . esc_html( $l[1] ) . '</em></span></label>';
		}
		$html .= '<span class="cw-f__error" role="alert"></span></fieldset>';
		$html .= cw_input( 'notes', 'Order notes', array( 'type' => 'textarea', 'width' => 'full', 'placeholder' => 'Gift message, gate code, best time to deliver…' ) );
		$html .= '<input type="hidden" name="items" value="" data-clay-items>';
		$html .= cw_form_traps();
		$html .= '<div class="cw-form__foot"><button class="cw-btn" type="submit" data-clay-place>Place order</button><p class="cw-form__fine">No payment is taken on this page. Concept shop: orders are saved for the demo only.</p></div>';
		$html .= '<p class="cw-form__status" aria-live="polite"></p></form>';
		$html .= '<aside class="clay-summary" aria-label="Order summary"><h2 class="clay-summary__title">Order summary</h2><div data-clay-summary><p class="clay-drawer__empty">Loading your bag…</p></div></aside>';
		$html .= '</div>';
		return $html;
	},
) );

/* ---------- Newsletter ---------- */
