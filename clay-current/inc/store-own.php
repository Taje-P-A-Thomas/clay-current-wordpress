<?php
/**
 * The theme's own shop engine, used when WooCommerce isn't active: products with colour
 * options and stock, a bag that the site prices, and a checkout that saves orders.
 * inc/store-woo.php does the same jobs with WooCommerce underneath.
 *
 * Delivery prices and the bag are in inc/store-own/delivery-and-bag.php; checkout, orders
 * and the newsletter list are in inc/store-own/checkout.php.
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

add_action(
	'init',
	function () {
		register_post_type(
			'clay_product',
			array(
				'labels'        => array(
					'name'          => 'Products',
					'singular_name' => 'Product',
					'add_new_item'  => 'Add a product',
					'edit_item'     => 'Edit product',
					'all_items'     => 'All products',
					'menu_name'     => 'Products',
					'view_item'     => 'View product',
				),
				'public'        => true,
				'show_in_rest'  => true,
				'has_archive'   => false,
				'rewrite'       => array(
					'slug'       => 'product',
					'with_front' => false,
				),
				'menu_icon'     => 'dashicons-cart',
				'menu_position' => 5,
				'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes' ),
			)
		);
		register_taxonomy(
			'clay_cat',
			'clay_product',
			array(
				'labels'            => array(
					'name'          => 'Product categories',
					'singular_name' => 'Product category',
					'add_new_item'  => 'Add a category',
					'menu_name'     => 'Categories',
				),
				'hierarchical'      => true,
				'public'            => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'rewrite'           => array( 'slug' => 'collection' ),
			)
		);
	}
);

cw_field_box(
	'clay_product',
	'Price and options',
	array(
		'price'      => array(
			'label' => 'Price',
			'type'  => 'number',
			'step'  => '0.01',
			'help'  => 'Without the currency sign.',
		),
		'sale_price' => array(
			'label' => 'Sale price (optional)',
			'type'  => 'number',
			'step'  => '0.01',
			'help'  => 'Leave empty when it isn\'t on sale.',
		),
		'badge'      => array(
			'label'   => 'Label',
			'type'    => 'select',
			'options' => array(
				''           => 'None',
				'new'        => 'New',
				'bestseller' => 'Bestseller',
				'limited'    => 'Small batch',
			),
		),
		'featured'   => array(
			'label' => 'Feature on the home page',
			'type'  => 'toggle',
		),
		'variants'   => array(
			'label' => 'Colours and stock',
			'type'  => 'lines',
			'help'  => 'One colour per line: Colour | stock | image ID. For example "Sage | 12 | 345". Stock goes down by itself when orders come in. Image ID is optional (find it in the Media Library).',
		),
		'details'    => array(
			'label' => 'Details',
			'type'  => 'lines',
			'help'  => 'One per line, for example "Holds: 350 ml".',
		),
		'care'       => array(
			'label' => 'Care',
			'type'  => 'textarea',
		),
	)
);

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
		$out['standard'] = array(
			'key'   => 'standard',
			'name'  => 'Standard',
			'stock' => 99,
			'image' => 0,
			'vid'   => 0,
		);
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

add_action(
	'save_post_clay_product',
	function ( $id ) {
		if ( has_post_thumbnail( $id ) ) {
			return;
		}
		foreach ( clay_variants( $id ) as $v ) {
			if ( $v['image'] ) {
				set_post_thumbnail( $id, $v['image'] );
				return;
			}
		}
	},
	20
);

add_filter(
	'manage_clay_product_posts_columns',
	function ( $c ) {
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
	}
);
add_action(
	'manage_clay_product_posts_custom_column',
	function ( $col, $id ) {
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
	},
	10,
	2
);
add_action(
	'admin_head',
	function () {
		echo '<style>.column-clay_thumb{width:56px}.column-clay_stock{width:160px}</style>';
	}
);

require CW_DIR . '/inc/store-own/delivery-and-bag.php';
require CW_DIR . '/inc/store-own/checkout.php';
