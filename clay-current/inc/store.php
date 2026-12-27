<?php
/**
 * The shop: product cards, live filters, the product page, the bag drawer, delivery prices,
 * a newsletter list and product details for search engines.
 *
 * The products, bag and checkout underneath come from one of two engines:
 * - inc/store-woo.php when WooCommerce is active: its products, cart and checkout, in this design.
 * - inc/store-own.php otherwise: the theme's own products, bag and checkout, with no plugins.
 * Both give the same small set of functions (clay_variants, clay_price, clay_regular and so on),
 * so everything in this file works the same on either.
 *
 * Product cards and the catalogue are in inc/store/catalogue.php; the product page, bag
 * drawer, newsletter and search-engine details are in inc/store/product.php.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** True when WooCommerce runs the shop. */
function clay_is_woo() {
	return class_exists( 'WooCommerce' ) && function_exists( 'wc_get_product' );
}

/** The delivery choices. Kept here because the checkout form in store-own.php uses them while it loads. */
function clay_deliveries() {
	return array(
		'kingston' => 'Kingston & St. Andrew courier (next working day)',
		'island'   => 'Island-wide delivery (2 to 4 working days)',
		'pickup'   => 'Collect from the studio (free)',
	);
}

require CW_DIR . '/inc/' . ( clay_is_woo() ? 'store-woo.php' : 'store-own.php' );

/* Category links open the shop with that filter on. */
add_filter(
	'term_link',
	function ( $url, $term ) {
		if ( clay_cat_tax() === $term->taxonomy ) {
			return add_query_arg( 'cat', $term->slug, clay_shop_url() );
		}
		return $url;
	},
	10,
	2
);

/** Glaze colours and their swatch shades. Any other colour name gets a neutral swatch. */
function clay_glazes() {
	return apply_filters(
		'clay_glazes',
		array(
			'charcoal'   => array( 'Charcoal', '#3a3532' ),
			'terracotta' => array( 'Terracotta', '#c0643f' ),
			'cream'      => array( 'Cream', '#ece4d6' ),
			'sand'       => array( 'Sand', '#d8c4a0' ),
			'ink'        => array( 'Ink', '#2c4255' ),
			'sage'       => array( 'Sage', '#8fa58a' ),
			'blush'      => array( 'Blush', '#d9a596' ),
		)
	);
}

/** Product categories that have products, in the order they were made. */
function clay_categories() {
	$cats = get_terms(
		array(
			'taxonomy'   => clay_cat_tax(),
			'hide_empty' => true,
			'orderby'    => 'term_id',
			'exclude'    => clay_hidden_cat_ids(),
		)
	);
	return is_wp_error( $cats ) ? array() : $cats;
}

function clay_swatch( $key ) {
	$g = clay_glazes();
	return isset( $g[ $key ] ) ? $g[ $key ][1] : '#b8b0a6';
}

function clay_on_sale( $id ) {
	return clay_price( $id ) < clay_regular( $id );
}

function clay_in_stock( $id ) {
	foreach ( clay_variants( $id ) as $v ) {
		if ( $v['stock'] > 0 ) {
			return true;
		}
	}
	return false;
}

function clay_variant_image_id( $id, $variant ) {
	return ! empty( $variant['image'] ) && get_post( $variant['image'] ) ? (int) $variant['image'] : (int) get_post_thumbnail_id( $id );
}

function clay_price_html( $id ) {
	$now = clay_price( $id );
	if ( clay_on_sale( $id ) ) {
		return '<span class="clay-price"><del>' . esc_html( cw_money( clay_regular( $id ) ) ) . '</del> <ins>' . esc_html( cw_money( $now ) ) . '</ins></span>';
	}
	return '<span class="clay-price">' . esc_html( cw_money( $now ) ) . '</span>';
}


require CW_DIR . '/inc/store/catalogue.php';
require CW_DIR . '/inc/store/product.php';
