<?php
/**
 * The theme's own shop engine: checkout, orders and the newsletter list.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- Checkout and orders ---------- */

function clay_next_order_no() {
	$n = (int) get_option( 'clay_order_seq', 1040 ) + 1;
	update_option( 'clay_order_seq', $n, false );
	return 'CC-' . $n;
}

cw_register_form(
	'order',
	array(
		'post_type' => 'clay_order',
		'label'     => 'Orders',
		'singular'  => 'Order',
		'icon'      => 'dashicons-clipboard',
		'statuses'  => array(
			'new'       => 'Awaiting payment',
			'paid'      => 'Paid',
			'packed'    => 'Packed',
			'shipped'   => 'Shipped',
			'done'      => 'Delivered',
			'cancelled' => 'Cancelled',
		),
		'columns'   => array( 'total', 'delivery', 'phone' ),
		'fields'    => array(
			'order_no' => array(
				'label' => 'Order',
				'type'  => 'computed',
			),
			'name'     => array(
				'label'    => 'Name',
				'required' => true,
				'error'    => 'Please tell us your name.',
			),
			'email'    => array(
				'label'    => 'Email',
				'type'     => 'email',
				'required' => true,
				'error'    => 'We send your receipt here.',
			),
			'phone'    => array(
				'label'    => 'Phone',
				'required' => true,
				'error'    => 'For the courier, on delivery day.',
			),
			'delivery' => array(
				'label'    => 'Delivery',
				'type'     => 'select',
				'required' => true,
				'options'  => clay_deliveries(),
			),
			'address'  => array( 'label' => 'Address' ),
			'parish'   => array( 'label' => 'Parish' ),
			'payment'  => array(
				'label'    => 'Payment',
				'type'     => 'select',
				'required' => true,
				'options'  => array(
					'transfer' => 'Bank transfer',
					'card'     => 'Card payment link',
					'cod'      => 'Cash on delivery',
				),
			),
			'notes'    => array(
				'label' => 'Notes',
				'type'  => 'textarea',
			),
			'items'    => array(
				'label'    => 'Items',
				'type'     => 'items',
				'required' => true,
				'error'    => 'Your bag is empty.',
			),
			'subtotal' => array(
				'label' => 'Subtotal',
				'type'  => 'computed',
			),
			'shipping' => array(
				'label' => 'Delivery charge',
				'type'  => 'computed',
			),
			'total'    => array(
				'label' => 'Total',
				'type'  => 'computed',
			),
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
	)
);

/* Order lines are kept so stock can go back on the shelf if the order is cancelled. */
add_action(
	'cw_form_saved',
	function ( $key, $post_id, $data ) {
		if ( 'order' === $key && ! empty( $data['_lines'] ) ) {
			$keep = array();
			foreach ( $data['_lines'] as $l ) {
				$keep[] = array(
					'id'      => $l['id'],
					'variant' => $l['variant'],
					'qty'     => $l['qty'],
				);
			}
			update_post_meta( $post_id, '_clay_lines', $keep );
		}
	},
	10,
	3
);

add_action(
	'updated_post_meta',
	function ( $meta_id, $post_id, $key, $value ) {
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
	},
	10,
	4
);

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

cw_block(
	'checkout',
	array(
		'title'         => 'Checkout',
		'description'   => 'Order summary and checkout form. Orders appear under Orders in the dashboard.',
		'icon'          => 'bag',
		'align'         => array( 'wide' ),
		'default_align' => 'wide',
		'render'        => function () {
			$parishes = array( '' => 'Choose a parish' );
			foreach ( clay_parishes() as $pa ) {
				$parishes[ $pa ] = $pa;
			}
			$html  = '<div class="clay-checkout" data-clay-checkout>';
			$html .= '<form class="cw-form clay-checkout__form" data-cw-form="order" novalidate>';
			$html .= '<h2 class="clay-step cw-f--full"><span>1</span> Your details</h2>';
			$html .= cw_input(
				'name',
				'Full name',
				array(
					'required'     => true,
					'autocomplete' => 'name',
					'width'        => 'full',
				)
			);
			$html .= cw_input(
				'email',
				'Email',
				array(
					'type'         => 'email',
					'required'     => true,
					'autocomplete' => 'email',
				)
			);
			$html .= cw_input(
				'phone',
				'Phone',
				array(
					'type'         => 'tel',
					'required'     => true,
					'autocomplete' => 'tel',
				)
			);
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
			$html .= cw_input(
				'address',
				'Street address',
				array(
					'autocomplete' => 'street-address',
					'width'        => 'full',
					'placeholder'  => 'House or apartment, street, district',
				)
			);
			$html .= cw_input(
				'parish',
				'Parish',
				array(
					'type'    => 'select',
					'options' => $parishes,
					'value'   => '',
				)
			);
			$html .= '</div>';
			$html .= '<h2 class="clay-step cw-f--full"><span>3</span> Payment</h2>';
			$html .= '<fieldset class="cw-f cw-f--full clay-options" data-field="payment"><legend class="screen-reader-text">Payment</legend>';
			foreach ( array(
				'transfer' => array( 'Bank transfer', 'We email our bank details. Your order ships once payment arrives.' ),
				'card'     => array( 'Card payment link', 'We email a secure link to pay by card.' ),
				'cod'      => array( 'Cash on delivery', 'Kingston, St. Andrew and studio pick-up only.' ),
			) as $k => $l ) {
				$html .= '<label class="clay-option"><input type="radio" name="payment" value="' . esc_attr( $k ) . '"' . ( 'transfer' === $k ? ' checked' : '' ) . '><span class="clay-option__text"><strong>' . esc_html( $l[0] ) . '</strong><em>' . esc_html( $l[1] ) . '</em></span></label>';
			}
			$html .= '<span class="cw-f__error" role="alert"></span></fieldset>';
			$html .= cw_input(
				'notes',
				'Order notes',
				array(
					'type'        => 'textarea',
					'width'       => 'full',
					'placeholder' => 'Gift message, gate code, best time to deliver…',
				)
			);
			$html .= '<input type="hidden" name="items" value="" data-clay-items>';
			$html .= cw_form_traps();
			$html .= '<div class="cw-form__foot"><button class="cw-btn" type="submit" data-clay-place>Place order</button><p class="cw-form__fine">No payment is taken on this page. Concept shop: orders are saved for the demo only.</p></div>';
			$html .= '<p class="cw-form__status" aria-live="polite"></p></form>';
			$html .= '<aside class="clay-summary" aria-label="Order summary"><h2 class="clay-summary__title">Order summary</h2><div data-clay-summary><p class="clay-drawer__empty">Loading your bag…</p></div></aside>';
			$html .= '</div>';
			return $html;
		},
	)
);

/* ---------- Newsletter ---------- */
