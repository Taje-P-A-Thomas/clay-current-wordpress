<?php
/**
 * WooCommerce under the Clay & Current design. Loaded instead of inc/store-own.php when
 * WooCommerce is active.
 *
 * - Products are WooCommerce variable products with a "Glaze" option; each glaze is a variation
 *   with its own photo, price and stock, and the theme's cards, filters and product page read them.
 * - The bag drawer talks to WooCommerce's cart through the Store API (see assets/js/site.js).
 * - Checkout is WooCommerce's Checkout block, styled to match, with delivery zones for Jamaica
 *   and offline payment methods.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'after_setup_theme',
	function () {
		add_theme_support( 'woocommerce' );
	}
);

/* ---------- The functions the shared shop code expects ---------- */

function clay_post_type() {
	return 'product';
}

function clay_cat_tax() {
	return 'product_cat';
}

/** WooCommerce's own "Uncategorized" stays out of the filters and tiles. */
function clay_hidden_cat_ids() {
	$id = (int) get_option( 'default_product_cat' );
	return $id ? array( $id ) : array();
}

function clay_shop_url() {
	$url = wc_get_page_permalink( 'shop' );
	return $url ? $url : home_url( '/shop/' );
}

function clay_checkout_url() {
	return wc_get_checkout_url();
}

/** One product object per request, however many times a page asks. */
function clay_wc( $id ) {
	static $cache = array();
	$id           = (int) $id;
	if ( ! array_key_exists( $id, $cache ) ) {
		$cache[ $id ] = wc_get_product( $id );
	}
	return $cache[ $id ];
}

/** How many a customer can buy now: 0 when sold out, 99 when stock isn't counted. */
function clay_stock_of( $p ) {
	if ( ! $p || ! $p->is_in_stock() ) {
		return 0;
	}
	return $p->managing_stock() ? max( 0, (int) $p->get_stock_quantity() ) : 99;
}

/** A product's glazes: key, name, stock, photo and WooCommerce variation ID. */
function clay_variants( $id ) {
	$p   = clay_wc( $id );
	$out = array();
	if ( $p && $p->is_type( 'variable' ) ) {
		foreach ( $p->get_children() as $vid ) {
			$v = clay_wc( $vid );
			if ( ! $v || 'publish' !== $v->get_status() ) {
				continue;
			}
			$name = '';
			foreach ( $v->get_attributes() as $tax => $value ) {
				if ( taxonomy_exists( $tax ) ) {
					$term  = get_term_by( 'slug', $value, $tax );
					$value = $term ? $term->name : $value;
				}
				$name = (string) $value;
				break;
			}
			if ( '' === $name ) {
				continue;
			}
			$key         = sanitize_title( $name );
			$out[ $key ] = array(
				'key'   => $key,
				'name'  => $name,
				'stock' => clay_stock_of( $v ),
				'image' => (int) $v->get_image_id( 'edit' ),
				'vid'   => (int) $vid,
			);
		}
	}
	if ( ! $out && $p ) {
		$out['standard'] = array(
			'key'   => 'standard',
			'name'  => 'Standard',
			'stock' => clay_stock_of( $p ),
			'image' => 0,
			'vid'   => (int) $p->get_id(),
		);
	}
	return $out;
}

/**
 * Save each colour's photo (and stock, where WooCommerce tracks it) back onto its variation.
 * The site's own setup calls this after it links each colour to its picture.
 */
function clay_save_variants( $id, $variants ) {
	foreach ( (array) $variants as $v ) {
		$obj = empty( $v['vid'] ) ? null : clay_wc( (int) $v['vid'] );
		if ( ! $obj ) {
			continue;
		}
		$changed = false;
		if ( ! empty( $v['image'] ) && (int) $v['image'] !== (int) $obj->get_image_id( 'edit' ) ) {
			$obj->set_image_id( (int) $v['image'] );
			$changed = true;
		}
		if ( isset( $v['stock'] ) && $obj->managing_stock() && (int) $v['stock'] !== (int) $obj->get_stock_quantity( 'edit' ) ) {
			$obj->set_stock_quantity( (int) $v['stock'] );
			$changed = true;
		}
		if ( $changed ) {
			$obj->save();
		}
	}
}

/** The full price, before any sale. */
function clay_regular( $id ) {
	$p = clay_wc( $id );
	if ( ! $p ) {
		return 0.0;
	}
	return (float) ( $p->is_type( 'variable' ) ? $p->get_variation_regular_price( 'min' ) : $p->get_regular_price() );
}

/** The price a customer pays now. */
function clay_price( $id ) {
	$p = clay_wc( $id );
	if ( ! $p ) {
		return 0.0;
	}
	return (float) ( $p->is_type( 'variable' ) ? $p->get_variation_price( 'min' ) : $p->get_price() );
}

function clay_is_featured( $id ) {
	$p = clay_wc( $id );
	return $p && $p->is_featured();
}

/** Photos for the product page: the main photo first, then the gallery. */
function clay_gallery_ids( $id ) {
	$p = clay_wc( $id );
	if ( ! $p ) {
		return array();
	}
	return array_values( array_unique( array_filter( array_merge( array( (int) $p->get_image_id() ), array_map( 'intval', $p->get_gallery_image_ids() ) ) ) ) );
}

function clay_bag_count() {
	return ( function_exists( 'WC' ) && WC()->cart ) ? (int) WC()->cart->get_cart_contents_count() : 0;
}

/* The label, details and care notes on the product page, edited beside WooCommerce's own fields. */
cw_field_box(
	'product',
	'Product page extras',
	array(
		'badge'   => array(
			'label'   => 'Label',
			'type'    => 'select',
			'options' => array(
				''           => 'None',
				'new'        => 'New',
				'bestseller' => 'Bestseller',
				'limited'    => 'Small batch',
			),
		),
		'details' => array(
			'label' => 'Details',
			'type'  => 'lines',
			'help'  => 'One per line, for example "Holds: 350 ml".',
		),
		'care'    => array(
			'label' => 'Care',
			'type'  => 'textarea',
		),
	)
);

/* ---------- Delivery prices come from WooCommerce's shipping zones ---------- */

/** The shipping method instances the setup made, so the product page quotes the live prices. */
function clay_ship_ids() {
	$ids = get_option( 'clay_woo_shipping', array() );
	return is_array( $ids ) ? $ids : array();
}

function clay_free_over() {
	$ids = clay_ship_ids();
	if ( ! empty( $ids['free'] ) ) {
		$s = get_option( 'woocommerce_free_shipping_' . (int) $ids['free'] . '_settings', array() );
		if ( isset( $s['min_amount'] ) && '' !== $s['min_amount'] ) {
			return (float) $s['min_amount'];
		}
	}
	return (float) cw_biz( 'free_over' );
}

function clay_rate( $method ) {
	if ( 'pickup' === $method ) {
		return 0;
	}
	$ids = clay_ship_ids();
	if ( ! empty( $ids[ $method ] ) ) {
		$s = get_option( 'woocommerce_flat_rate_' . (int) $ids[ $method ] . '_settings', array() );
		if ( isset( $s['cost'] ) && is_numeric( $s['cost'] ) ) {
			return (float) $s['cost'];
		}
	}
	return (float) cw_biz( 'kingston' === $method ? 'rate_kingston' : 'rate_island' );
}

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

/* When an order qualifies for free delivery, don't also offer the paid courier. */
add_filter(
	'woocommerce_package_rates',
	function ( $rates ) {
		$free = array_filter(
			$rates,
			function ( $r ) {
				return 'free_shipping' === $r->get_method_id();
			}
		);
		if ( ! $free ) {
			return $rates;
		}
		return array_filter(
			$rates,
			function ( $r ) {
				return in_array( $r->get_method_id(), array( 'free_shipping', 'pickup_location', 'local_pickup' ), true );
			}
		);
	},
	100
);

/* Jamaica has no postcodes, and its states are parishes. */
add_filter(
	'woocommerce_get_country_locale',
	function ( $locale ) {
		$locale['JM'] = array_merge(
			isset( $locale['JM'] ) ? $locale['JM'] : array(),
			array(
				'postcode' => array(
					'required' => false,
					'hidden'   => true,
				),
				'state'    => array(
					'label'    => 'Parish',
					'required' => true,
				),
				'city'     => array( 'label' => 'Town or district' ),
			)
		);
		return $locale;
	}
);

/* ---------- The bag drawer uses WooCommerce's cart ---------- */

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_add_inline_script(
			'cw-site',
			'window.clayWoo = ' . wp_json_encode(
				array(
					'api'      => esc_url_raw( rest_url( 'wc/store/v1/' ) ),
					'count'    => clay_bag_count(),
					'freeOver' => clay_free_over(),
					'nonce'    => wp_create_nonce( 'wc_store_api' ),
				)
			) . ';',
			'before'
		);
	},
	20
);

/* The theme's checkout block, if it's still on a page, points to WooCommerce's checkout. */
cw_block(
	'checkout',
	array(
		'title'       => 'Checkout',
		'description' => 'WooCommerce runs checkout on this site. This block links to it.',
		'icon'        => 'bag',
		'render'      => function () {
			return '<p class="cw-empty">Checkout has moved. <a href="' . esc_url( clay_checkout_url() ) . '">Go to checkout</a></p>';
		},
	)
);

/* Product pages: WooCommerce's single product, drawn by the theme's product block. */
add_filter( 'woocommerce_product_variation_title_include_attributes', '__return_false' );

// Show Jamaican dollars as J$ so they can't be read as US dollars.
add_filter(
	'woocommerce_currency_symbol',
	function ( $symbol, $currency ) {
		return 'JMD' === $currency ? 'J$' : $symbol;
	},
	10,
	2
);
