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
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** True when WooCommerce runs the shop. */
function clay_is_woo() {
	return class_exists( 'WooCommerce' ) && function_exists( 'wc_get_product' );
}

require CW_DIR . '/inc/' . ( clay_is_woo() ? 'store-woo.php' : 'store-own.php' );

/* Category links open the shop with that filter on. */
add_filter( 'term_link', function ( $url, $term ) {
	if ( clay_cat_tax() === $term->taxonomy ) {
		return add_query_arg( 'cat', $term->slug, clay_shop_url() );
	}
	return $url;
}, 10, 2 );

/** Glaze colours and their swatch shades. Any other colour name gets a neutral swatch. */
function clay_glazes() {
	return apply_filters( 'clay_glazes', array(
		'charcoal'   => array( 'Charcoal', '#3a3532' ),
		'terracotta' => array( 'Terracotta', '#c0643f' ),
		'cream'      => array( 'Cream', '#ece4d6' ),
		'sand'       => array( 'Sand', '#d8c4a0' ),
		'ink'        => array( 'Ink', '#2c4255' ),
		'sage'       => array( 'Sage', '#8fa58a' ),
		'blush'      => array( 'Blush', '#d9a596' ),
	) );
}

/** Product categories that have products, in the order they were made. */
function clay_categories() {
	$cats = get_terms( array( 'taxonomy' => clay_cat_tax(), 'hide_empty' => true, 'orderby' => 'term_id', 'exclude' => clay_hidden_cat_ids() ) );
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


/* ---------- Product cards and the catalogue ---------- */

function clay_card( $p, $i = 0 ) {
	$id       = $p->ID;
	$variants = clay_variants( $id );
	$first    = null;
	foreach ( $variants as $v ) {
		if ( $v['stock'] > 0 ) {
			$first = $v;
			break;
		}
	}
	$main   = reset( $variants );
	$img_id = clay_variant_image_id( $id, $main );
	$second = count( $variants ) > 1 ? clay_variant_image_id( $id, array_values( $variants )[1] ) : 0;
	$badges = '';
	if ( ! $first ) {
		$badges .= '<span class="clay-badge clay-badge--out">Sold out</span>';
	} elseif ( clay_on_sale( $id ) ) {
		$badges .= '<span class="clay-badge clay-badge--sale">Sale</span>';
	}
	$labels = array( 'new' => 'New', 'bestseller' => 'Bestseller', 'limited' => 'Small batch' );
	$badge  = cw_meta( $id, 'badge' );
	if ( $badge && isset( $labels[ $badge ] ) ) {
		$badges .= '<span class="clay-badge">' . esc_html( $labels[ $badge ] ) . '</span>';
	}
	$url  = get_permalink( $id );
	$html = '<article class="clay-card reveal reveal-d' . ( $i % 4 ) . '"><div class="clay-card__frame">';
	$html .= '<a class="clay-card__media" href="' . esc_url( $url ) . '" tabindex="-1" aria-hidden="true">';
	$html .= $img_id ? wp_get_attachment_image( $img_id, 'medium_large', false, array( 'class' => 'clay-card__img', 'loading' => 'lazy', 'sizes' => '(max-width: 700px) 50vw, 25vw' ) ) : '<span class="cw-noimg"></span>';
	if ( $second && $second !== $img_id ) {
		$html .= wp_get_attachment_image( $second, 'medium_large', false, array( 'class' => 'clay-card__img clay-card__img--alt', 'loading' => 'lazy', 'alt' => '', 'sizes' => '(max-width: 700px) 50vw, 25vw' ) );
	}
	$html .= '</a>';
	$html .= $badges ? '<div class="clay-card__badges">' . $badges . '</div>' : '';
	if ( $first ) {
		$html .= '<button type="button" class="clay-card__add" data-clay-add="' . (int) $id . '" data-variant="' . esc_attr( $first['key'] ) . '" data-vid="' . (int) $first['vid'] . '" aria-label="' . esc_attr( 'Add ' . $p->post_title . ' in ' . $first['name'] . ' to bag' ) . '">' . cw_icon( 'plus', 18 ) . '<span>Quick add</span></button>';
	}
	$html .= '</div><div class="clay-card__body"><h3 class="clay-card__title"><a href="' . esc_url( $url ) . '">' . esc_html( $p->post_title ) . '</a></h3>' . clay_price_html( $id ) . '</div>';
	if ( count( $variants ) > 1 ) {
		$html .= '<ul class="clay-dots" aria-label="Colours">';
		foreach ( $variants as $v ) {
			$html .= '<li title="' . esc_attr( $v['name'] ) . '" style="--sw:' . esc_attr( clay_swatch( $v['key'] ) ) . '"' . ( $v['stock'] ? '' : ' class="is-out"' ) . '><span class="screen-reader-text">' . esc_html( $v['name'] ) . '</span></li>';
		}
		$html .= '</ul>';
	}
	return $html . '</article>';
}

/** Products for the catalogue, from filter values. */
function clay_query( $f ) {
	$f    = wp_parse_args( $f, array( 'cat' => '', 'colour' => '', 'max' => 0, 'stock' => false, 'sort' => 'featured', 'sale' => false ) );
	$args = array( 'post_type' => clay_post_type(), 'numberposts' => -1, 'post_status' => 'publish' );
	if ( $f['cat'] ) {
		$args['tax_query'] = array( array( 'taxonomy' => clay_cat_tax(), 'field' => 'slug', 'terms' => sanitize_title( $f['cat'] ) ) );
	}
	$posts = get_posts( $args );
	$posts = array_values( array_filter( $posts, function ( $p ) use ( $f ) {
		if ( $f['colour'] && ! isset( clay_variants( $p->ID )[ sanitize_title( $f['colour'] ) ] ) ) {
			return false;
		}
		if ( $f['max'] && clay_price( $p->ID ) > (float) $f['max'] ) {
			return false;
		}
		if ( $f['stock'] && ! clay_in_stock( $p->ID ) ) {
			return false;
		}
		if ( $f['sale'] && ! clay_on_sale( $p->ID ) ) {
			return false;
		}
		return true;
	} ) );
	usort( $posts, function ( $a, $b ) use ( $f ) {
		switch ( $f['sort'] ) {
			case 'price-asc':
				return clay_price( $a->ID ) <=> clay_price( $b->ID );
			case 'price-desc':
				return clay_price( $b->ID ) <=> clay_price( $a->ID );
			case 'newest':
				return strcmp( $b->post_date, $a->post_date ) ?: ( $b->ID <=> $a->ID );
			default:
				$fa = (int) clay_is_featured( $a->ID );
				$fb = (int) clay_is_featured( $b->ID );
				return ( $fb <=> $fa ) ?: ( $a->menu_order <=> $b->menu_order );
		}
	} );
	return $posts;
}

function clay_sorts() {
	return array( 'featured' => 'Featured', 'newest' => 'Newest', 'price-asc' => 'Price: low to high', 'price-desc' => 'Price: high to low' );
}

function clay_filters_from( $src ) {
	$sort = isset( $src['sort'] ) ? sanitize_key( $src['sort'] ) : 'featured';
	return array(
		'cat'    => isset( $src['cat'] ) ? sanitize_title( wp_unslash( $src['cat'] ) ) : '',
		'colour' => isset( $src['colour'] ) ? sanitize_title( wp_unslash( $src['colour'] ) ) : '',
		'max'    => isset( $src['max'] ) ? max( 0, (int) $src['max'] ) : 0,
		'stock'  => ! empty( $src['stock'] ),
		'sale'   => ! empty( $src['sale'] ),
		'sort'   => isset( clay_sorts()[ $sort ] ) ? $sort : 'featured',
	);
}

function clay_grid_html( $posts ) {
	if ( ! $posts ) {
		return '<div class="clay-none"><p><strong>Nothing matches those filters.</strong></p><p>Try another colour or a higher price.</p><button type="button" class="cw-btn cw-btn--ghost" data-clay-reset>Clear filters</button></div>';
	}
	$html = '';
	foreach ( $posts as $i => $p ) {
		$html .= clay_card( $p, $i );
	}
	return $html;
}

function clay_count_label( $n ) {
	return sprintf( _n( '%d piece', '%d pieces', $n, 'default' ), $n );
}

/* The highest product price, rounded up, for the price slider. */
function clay_price_ceiling() {
	$max = 0;
	foreach ( get_posts( array( 'post_type' => clay_post_type(), 'numberposts' => -1, 'fields' => 'ids', 'post_status' => 'publish' ) ) as $id ) {
		$max = max( $max, clay_price( $id ) );
	}
	$step = clay_price_step( $max );
	return (int) ( ceil( max( $step, $max ) / $step ) * $step );
}

/** Slider steps that suit the currency: 500 for Jamaican dollars, 5 for US dollars. */
function clay_price_step( $max ) {
	return $max > 2000 ? 500 : 5;
}

/* The full shop: filters on the left, products on the right. Works without JavaScript too. */
cw_block( 'shop', array(
	'title'         => 'Shop with filters',
	'description'   => 'Every product, with category, colour, price and stock filters and sorting.',
	'icon'          => 'bag',
	'align'         => array( 'wide', 'full' ),
	'default_align' => 'wide',
	'render'        => function () {
		$f       = clay_filters_from( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! $f['cat'] && is_tax( clay_cat_tax() ) ) {
			$f['cat'] = get_queried_object()->slug;
		}
		$posts   = clay_query( $f );
		$ceiling = clay_price_ceiling();
		$cats    = clay_categories();
		$action  = esc_url( clay_shop_url() );

		$html  = '<div class="clay-shop" data-clay-shop>';
		$html .= '<form class="clay-filters" method="get" action="' . $action . '" data-clay-filters aria-label="Filter products">';
		$html .= '<div class="clay-filters__head"><h2 class="clay-filters__title">Filter</h2><button type="button" class="clay-filters__close" data-clay-filters-close aria-label="Close filters">' . cw_icon( 'close', 20 ) . '</button></div>';

		$html .= '<fieldset class="clay-fs"><legend>Category</legend><div class="clay-chips">';
		$html .= '<label class="clay-chip"><input type="radio" name="cat" value=""' . checked( '', $f['cat'], false ) . '><span>All</span></label>';
		if ( ! is_wp_error( $cats ) ) {
			foreach ( $cats as $c ) {
				$html .= '<label class="clay-chip"><input type="radio" name="cat" value="' . esc_attr( $c->slug ) . '"' . checked( $c->slug, $f['cat'], false ) . '><span>' . esc_html( $c->name ) . '</span></label>';
			}
		}
		$html .= '</div></fieldset>';

		$html .= '<fieldset class="clay-fs"><legend>Colour</legend><div class="clay-swatches">';
		$html .= '<label class="clay-sw clay-sw--any"><input type="radio" name="colour" value=""' . checked( '', $f['colour'], false ) . '><span title="Any colour"></span><em>Any</em></label>';
		foreach ( clay_glazes() as $key => $g ) {
			$html .= '<label class="clay-sw"><input type="radio" name="colour" value="' . esc_attr( $key ) . '"' . checked( $key, $f['colour'], false ) . '><span style="--sw:' . esc_attr( $g[1] ) . '" title="' . esc_attr( $g[0] ) . '"></span><em>' . esc_html( $g[0] ) . '</em></label>';
		}
		$html .= '</div></fieldset>';

		$max   = $f['max'] ? min( $f['max'], $ceiling ) : $ceiling;
		$html .= '<fieldset class="clay-fs"><legend>Price</legend><label class="clay-range"><span>Up to <output data-clay-max-out>' . esc_html( cw_money( $max ) ) . '</output></span><input type="range" name="max" min="' . (int) clay_price_step( $ceiling ) . '" max="' . (int) $ceiling . '" step="' . (int) clay_price_step( $ceiling ) . '" value="' . (int) $max . '" data-ceiling="' . (int) $ceiling . '"></label></fieldset>';

		$html .= '<fieldset class="clay-fs"><legend class="screen-reader-text">More</legend>';
		$html .= '<label class="clay-check"><input type="checkbox" name="stock" value="1"' . checked( $f['stock'], true, false ) . '> In stock only</label>';
		$html .= '<label class="clay-check"><input type="checkbox" name="sale" value="1"' . checked( $f['sale'], true, false ) . '> On sale</label></fieldset>';
		$html .= '<noscript><button class="cw-btn" type="submit">Apply filters</button></noscript>';
		$html .= '<button type="button" class="clay-filters__reset" data-clay-reset>Clear all</button>';
		$html .= '</form>';

		$html .= '<div class="clay-shop__main">';
		$html .= '<div class="clay-shop__bar"><button type="button" class="clay-shop__filter-btn" data-clay-filters-open>' . cw_icon( 'filter', 18 ) . ' Filter</button><p class="clay-shop__count" data-clay-count aria-live="polite">' . esc_html( clay_count_label( count( $posts ) ) ) . '</p>';
		$html .= '<label class="clay-sort"><span>Sort</span><select name="sort" form="" data-clay-sort>';
		foreach ( clay_sorts() as $k => $l ) {
			$html .= '<option value="' . esc_attr( $k ) . '"' . selected( $k, $f['sort'], false ) . '>' . esc_html( $l ) . '</option>';
		}
		$html .= '</select></label></div>';
		$html .= '<div class="clay-grid" data-clay-grid>' . clay_grid_html( $posts ) . '</div>';
		$html .= '</div></div>';
		return $html;
	},
) );

/* A row of products: featured, newest, on sale, a category, or related to the product on screen. */
cw_block( 'products', array(
	'title'         => 'Product row',
	'description'   => 'A row of product cards.',
	'icon'          => 'grid',
	'align'         => array( 'wide', 'full' ),
	'default_align' => 'wide',
	'context'       => true,
	'controls'      => array(
		'show'  => array( 'type' => 'select', 'label' => 'Show', 'default' => 'featured', 'options' => array( 'featured' => 'Featured', 'newest' => 'Newest', 'sale' => 'On sale', 'related' => 'Related to this product' ) ),
		'count'   => array( 'type' => 'range', 'label' => 'How many', 'default' => 4, 'min' => 2, 'max' => 8 ),
		'heading' => array( 'type' => 'text', 'label' => 'Heading (optional)', 'default' => '' ),
	),
	'render'        => function ( $a, $content, $block ) {
		$count = max( 1, (int) $a['count'] );
		if ( 'related' === $a['show'] ) {
			$id    = cw_block_post_id( $block );
			$cats  = cw_term_slugs( $id, clay_cat_tax() );
			$posts = array_filter( clay_query( array( 'cat' => $cats ? $cats[0] : '' ) ), function ( $p ) use ( $id ) {
				return $p->ID !== $id;
			} );
			if ( count( $posts ) < $count ) {
				$have  = wp_list_pluck( $posts, 'ID' );
				$extra = array_filter( clay_query( array( 'sort' => 'featured' ) ), function ( $p ) use ( $id, $have ) {
					return $p->ID !== $id && ! in_array( $p->ID, $have, true );
				} );
				$posts = array_merge( $posts, $extra );
			}
		} elseif ( 'sale' === $a['show'] ) {
			$posts = clay_query( array( 'sale' => true ) );
		} else {
			$posts = clay_query( array( 'sort' => $a['show'] ) );
		}
		$posts = array_slice( array_values( $posts ), 0, $count );
		if ( ! $posts ) {
			return '<div class="cw-empty">Add products under Products in the dashboard and they will appear here.</div>';
		}
		$html = '<div class="clay-row">';
		if ( ! empty( $a['heading'] ) ) {
			$link  = 'sale' === $a['show'] ? add_query_arg( 'sale', 1, clay_shop_url() ) : clay_shop_url();
			$html .= '<div class="clay-row__head"><h2 class="clay-row__title">' . esc_html( $a['heading'] ) . '</h2><a class="link-arrow" href="' . esc_url( $link ) . '">Shop all</a></div>';
		}
		$html .= '<div class="clay-grid clay-grid--row">';
		foreach ( $posts as $i => $p ) {
			$html .= clay_card( $p, $i );
		}
		return $html . '</div></div>';
	},
) );

/* Category tiles with a photo from one of each category's products. */
cw_block( 'categories', array(
	'title'         => 'Category tiles',
	'icon'          => 'grid',
	'align'         => array( 'wide', 'full' ),
	'default_align' => 'wide',
	'render'        => function () {
		$cats = clay_categories();
		if ( ! $cats || is_wp_error( $cats ) ) {
			return '<div class="cw-empty">Add product categories to show them here.</div>';
		}
		$html = '<div class="clay-cats">';
		foreach ( $cats as $i => $c ) {
			$img = (int) get_term_meta( $c->term_id, 'clay_image', true );
			if ( ! $img ) {
				$first = get_posts( array( 'post_type' => clay_post_type(), 'numberposts' => 1, 'tax_query' => array( array( 'taxonomy' => clay_cat_tax(), 'terms' => $c->term_id ) ) ) );
				$img   = $first ? (int) get_post_thumbnail_id( $first[0]->ID ) : 0;
			}
			$html .= '<a class="clay-cat reveal reveal-d' . ( $i % 4 ) . '" href="' . esc_url( get_term_link( $c ) ) . '">' . ( $img ? wp_get_attachment_image( $img, 'medium_large', false, array( 'loading' => 'lazy', 'alt' => '' ) ) : '' ) . '<span class="clay-cat__label"><strong>' . esc_html( $c->name ) . '</strong><em>' . esc_html( clay_count_label( $c->count ) ) . '</em></span></a>';
		}
		return $html . '</div>';
	},
) );

/* ---------- One product ---------- */

cw_block( 'product', array(
	'title'       => 'Product details',
	'description' => 'Photos, colours, price, stock and add to bag for the product on screen.',
	'icon'        => 'bag',
	'context'     => true,
	'align'       => array( 'wide' ),
	'default_align' => 'wide',
	'render'      => function ( $a, $content, $block ) {
		$id = cw_block_post_id( $block );
		$p  = get_post( $id );
		if ( ! $p || clay_post_type() !== $p->post_type ) {
			return '<div class="cw-empty">This block shows the product on a product page.</div>';
		}
		$variants = clay_variants( $id );
		$current  = null;
		foreach ( $variants as $v ) {
			if ( $v['stock'] > 0 ) {
				$current = $v;
				break;
			}
		}
		$current = $current ? $current : reset( $variants );
		$cats    = get_the_terms( $id, clay_cat_tax() );

		// Photos: one per colour, plus any extra gallery images.
		$shots = array();
		foreach ( $variants as $v ) {
			$img = clay_variant_image_id( $id, $v );
			if ( $img && ! isset( $shots[ $img ] ) ) {
				$shots[ $img ] = $v['key'];
			}
		}
		foreach ( clay_gallery_ids( $id ) as $g ) {
			if ( ! isset( $shots[ $g ] ) ) {
				$shots[ $g ] = '';
			}
		}

		$html  = '<div class="clay-product" data-clay-product="' . (int) $id . '">';
		$html .= '<div class="clay-gallery" data-cw-lightbox>';
		$html .= '<div class="clay-gallery__main">';
		$n = 0;
		foreach ( $shots as $img => $vkey ) {
			$on    = $vkey ? $vkey === $current['key'] : 0 === $n;
			$html .= '<figure class="clay-gallery__shot' . ( $on ? ' is-on' : '' ) . '" data-shot="' . esc_attr( $vkey ) . '">' . wp_get_attachment_image( $img, 'large', false, array( 'data-full' => wp_get_attachment_image_url( $img, 'full' ), 'loading' => $n ? 'lazy' : 'eager', 'sizes' => '(max-width: 900px) 100vw, 55vw' ) ) . '</figure>';
			$n++;
		}
		$html .= '</div>';
		if ( count( $shots ) > 1 ) {
			$html .= '<div class="clay-gallery__thumbs" role="list">';
			$n = 0;
			foreach ( $shots as $img => $vkey ) {
				$on    = $vkey ? $vkey === $current['key'] : 0 === $n;
				$html .= '<button type="button" role="listitem" class="clay-thumb' . ( $on ? ' is-on' : '' ) . '" data-thumb="' . (int) $n . '" aria-label="Show photo ' . ( $n + 1 ) . '">' . wp_get_attachment_image( $img, 'thumbnail', false, array( 'alt' => '' ) ) . '</button>';
				$n++;
			}
			$html .= '</div>';
		}
		$html .= '</div>';

		$html .= '<div class="clay-buy">';
		if ( $cats && ! is_wp_error( $cats ) ) {
			$html .= '<p class="eyebrow"><a href="' . esc_url( get_term_link( $cats[0] ) ) . '">' . esc_html( $cats[0]->name ) . '</a></p>';
		}
		$html .= '<h1 class="clay-buy__title">' . esc_html( $p->post_title ) . '</h1>';
		$html .= '<p class="clay-buy__price">' . clay_price_html( $id ) . ( clay_on_sale( $id ) ? ' <span class="clay-badge clay-badge--sale">Save ' . esc_html( cw_money( clay_regular( $id ) - clay_price( $id ) ) ) . '</span>' : '' ) . '</p>';
		$html .= $p->post_excerpt ? '<p class="clay-buy__lede">' . esc_html( $p->post_excerpt ) . '</p>' : '';

		$html .= '<form class="clay-buy__form" data-clay-buy>';
		$html .= '<input type="hidden" name="product" value="' . (int) $id . '">';
		if ( count( $variants ) > 1 || 'standard' !== $current['key'] ) {
			$html .= '<fieldset class="clay-fs"><legend>Colour: <strong data-clay-colour-name>' . esc_html( $current['name'] ) . '</strong></legend><div class="clay-swatches clay-swatches--lg">';
			foreach ( $variants as $v ) {
				$html .= '<label class="clay-sw' . ( $v['stock'] ? '' : ' is-out' ) . '"><input type="radio" name="variant" value="' . esc_attr( $v['key'] ) . '" data-name="' . esc_attr( $v['name'] ) . '" data-stock="' . (int) $v['stock'] . '" data-vid="' . (int) $v['vid'] . '"' . checked( $v['key'], $current['key'], false ) . '><span style="--sw:' . esc_attr( clay_swatch( $v['key'] ) ) . '" title="' . esc_attr( $v['name'] . ( $v['stock'] ? '' : ' (sold out)' ) ) . '"></span><em>' . esc_html( $v['name'] ) . '</em></label>';
			}
			$html .= '</div></fieldset>';
		} else {
			$html .= '<input type="hidden" name="variant" value="' . esc_attr( $current['key'] ) . '" data-stock="' . (int) $current['stock'] . '" data-vid="' . (int) $current['vid'] . '">';
		}
		$html .= '<p class="clay-stock" data-clay-stock></p>';
		$html .= '<div class="clay-buy__row"><div class="clay-qty"><button type="button" data-qty="-1" aria-label="One fewer">' . cw_icon( 'minus', 16 ) . '</button><input type="number" name="qty" value="1" min="1" max="' . (int) max( 1, $current['stock'] ) . '" aria-label="Quantity" inputmode="numeric"><button type="button" data-qty="1" aria-label="One more">' . cw_icon( 'plus', 16 ) . '</button></div>';
		$html .= '<button type="submit" class="cw-btn clay-buy__add" data-clay-add-btn>Add to bag</button></div>';
		$html .= '<p class="clay-buy__perks">' . cw_icon( 'truck', 18 ) . ' Free island-wide delivery over ' . esc_html( cw_money( clay_free_over() ) ) . ' <span>·</span> ' . cw_icon( 'shield', 18 ) . ' 30-day returns</p>';
		$html .= '</form>';

		$html .= '<div class="clay-acc">';
		$story = trim( apply_filters( 'the_content', $p->post_content ) );
		if ( $story ) {
			$html .= '<details open><summary>About this piece</summary><div class="clay-acc__body">' . $story . '</div></details>';
		}
		$details = cw_lines( cw_meta( $id, 'details' ) );
		if ( $details ) {
			$html .= '<details><summary>Size and details</summary><div class="clay-acc__body"><dl class="clay-spec">';
			foreach ( $details as $line ) {
				$bits  = array_map( 'trim', explode( ':', $line, 2 ) );
				$html .= isset( $bits[1] ) ? '<div><dt>' . esc_html( $bits[0] ) . '</dt><dd>' . esc_html( $bits[1] ) . '</dd></div>' : '<div><dd>' . esc_html( $bits[0] ) . '</dd></div>';
			}
			$html .= '</dl></div></details>';
		}
		if ( cw_meta( $id, 'care' ) ) {
			$html .= '<details><summary>Care</summary><div class="clay-acc__body">' . wpautop( esc_html( cw_meta( $id, 'care' ) ) ) . '</div></details>';
		}
		$html .= '<details><summary>Delivery and returns</summary><div class="clay-acc__body"><p>Kingston and St. Andrew: ' . esc_html( cw_money( clay_rate( 'kingston' ) ) ) . ', next working day. Island-wide: ' . esc_html( cw_money( clay_rate( 'island' ) ) ) . ', two to four working days. Free on orders over ' . esc_html( cw_money( clay_free_over() ) ) . ', or collect from the studio for free.</p><p>Changed your mind? Send it back unused within 30 days for a full refund.</p></div></details>';
		$html .= '</div></div></div>';
		return $html;
	},
) );

function clay_deliveries() {
	return array(
		'kingston' => 'Kingston & St. Andrew courier (next working day)',
		'island'   => 'Island-wide delivery (2 to 4 working days)',
		'pickup'   => 'Collect from the studio (free)',
	);
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'clay/v1', '/products', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function ( WP_REST_Request $r ) {
			$f     = clay_filters_from( $r->get_query_params() );
			$posts = clay_query( $f );
			return array( 'count' => count( $posts ), 'label' => clay_count_label( count( $posts ) ), 'html' => clay_grid_html( $posts ) );
		},
	) );
} );

/* ---------- The bag button in the header, and the drawer it opens ---------- */

cw_block( 'cart-button', array(
	'title'  => 'Bag button',
	'icon'   => 'bag',
	'render' => function () {
		$n = clay_bag_count();
		return '<button type="button" class="clay-bag-btn" data-clay-open-cart aria-label="' . esc_attr( $n ? sprintf( 'Open your bag, %d %s', $n, 1 === $n ? 'item' : 'items' ) : 'Open your bag' ) . '">' . cw_icon( 'bag', 22 ) . '<span class="clay-bag-btn__count" data-clay-count-badge' . ( $n ? '' : ' hidden' ) . '>' . (int) $n . '</span></button>';
	},
) );

add_action( 'wp_footer', function () {
	$checkout = clay_checkout_url();
	echo '<div class="clay-drawer" data-clay-drawer hidden><div class="clay-drawer__scrim" data-clay-close-cart></div>';
	echo '<aside class="clay-drawer__panel" role="dialog" aria-modal="true" aria-labelledby="clay-drawer-title" tabindex="-1">';
	echo '<header class="clay-drawer__head"><h2 id="clay-drawer-title">Your bag</h2><button type="button" class="clay-drawer__x" data-clay-close-cart aria-label="Close your bag">' . cw_icon( 'close', 22 ) . '</button></header>'; // phpcs:ignore
	echo '<div class="clay-ship" data-clay-ship></div>';
	echo '<div class="clay-drawer__body" data-clay-lines><p class="clay-drawer__empty">Your bag is empty.</p></div>';
	echo '<footer class="clay-drawer__foot" data-clay-foot hidden><div class="clay-drawer__sub"><span>Subtotal</span><strong data-clay-subtotal></strong></div><p class="clay-drawer__fine">Delivery is worked out at checkout.</p><a class="cw-btn cw-btn--block" href="' . esc_url( $checkout ) . '">Checkout</a></footer>';
	echo '</aside></div>';
	echo '<div class="clay-toast" data-clay-toast role="status" aria-live="polite"></div>';
} );

/* ---------- Newsletter ---------- */

cw_register_form( 'news', array(
	'post_type' => 'clay_sub',
	'label'     => 'Newsletter',
	'singular'  => 'Subscriber',
	'icon'      => 'dashicons-megaphone',
	'statuses'  => array( 'new' => 'Subscribed', 'unsubscribed' => 'Unsubscribed' ),
	'columns'   => array( 'email' ),
	'fields'    => array(
		'email' => array( 'label' => 'Email', 'type' => 'email', 'required' => true, 'error' => 'Please enter your email.' ),
	),
	'validate'  => function ( $d ) {
		$dupe = get_posts( array( 'post_type' => 'clay_sub', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_cw_email', 'meta_value' => $d['email'] ) );
		if ( $dupe ) {
			return new WP_Error( 'clay_dupe', 'You\'re already on the list. Thank you!', array( 'fields' => array( 'email' => 'Already subscribed.' ) ) );
		}
		return $d;
	},
	'title'     => function ( $d ) {
		return $d['email'];
	},
	'confirm'   => function () {
		return "Welcome to the studio list!\n\nYou'll hear about new glazes and kiln openings first, about once a month. Unsubscribe any time by replying to this email.\n\n" . cw_biz( 'name' );
	},
	'success'   => 'You\'re on the list. Look out for the next kiln opening!',
) );

cw_block( 'newsletter', array(
	'title'    => 'Newsletter signup',
	'icon'     => 'mail',
	'controls' => array( 'button' => array( 'type' => 'text', 'label' => 'Button text', 'default' => 'Join the list' ) ),
	'render'   => function ( $a ) {
		return '<form class="clay-news" data-cw-form="news" novalidate><div class="cw-f" data-field="email"><label for="clay-news-email" class="screen-reader-text">Email</label><input id="clay-news-email" type="email" name="email" placeholder="Your email address" autocomplete="email" required><span class="cw-f__error" role="alert"></span></div>' . cw_form_traps() . '<button class="cw-btn" type="submit">' . esc_html( $a['button'] ? $a['button'] : 'Join the list' ) . '</button><p class="cw-form__status" aria-live="polite"></p></form>';
	},
) );

/* ---------- Search engines ---------- */

add_filter( 'cw_og_image', function () {
	return cw_img( 'hero', 'large' );
} );

add_filter( 'cw_schema', function ( $graph ) {
	$store                 = cw_schema_business( 'Store' );
	$store['priceRange']   = '$$';
	$store['currenciesAccepted'] = cw_biz( 'currency_code' );
	$graph[] = $store;
	if ( is_singular( clay_post_type() ) ) {
		$id     = get_the_ID();
		$offers = array();
		foreach ( clay_variants( $id ) as $v ) {
			$offers[] = array(
				'@type'         => 'Offer',
				'name'          => $v['name'],
				'price'         => (string) clay_price( $id ),
				'priceCurrency' => cw_biz( 'currency_code' ),
				'availability'  => $v['stock'] ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
				'url'           => get_permalink( $id ),
			);
		}
		$cats    = cw_term_names( $id, clay_cat_tax() );
		$graph[] = array(
			'@type'       => 'Product',
			'@id'         => get_permalink( $id ) . '#product',
			'name'        => get_the_title( $id ),
			'description' => get_the_excerpt( $id ),
			'image'       => get_the_post_thumbnail_url( $id, 'large' ),
			'sku'         => 'CC-' . $id,
			'category'    => $cats ? $cats[0] : '',
			'brand'       => array( '@type' => 'Brand', 'name' => cw_biz( 'name' ) ),
			'offers'      => $offers,
		);
	}
	return $graph;
} );

/* Delivery prices from Business details, so the help page never goes out of date. */
cw_block( 'delivery-rates', array(
	'title'  => 'Delivery prices',
	'icon'   => 'truck',
	'render' => function () {
		$times = array( 'kingston' => 'Next working day', 'island' => '2 to 4 working days', 'pickup' => 'Ready in 1 working day' );
		$html  = '<table class="clay-rates"><thead><tr><th scope="col">Delivery</th><th scope="col">Arrives</th><th scope="col">Price</th></tr></thead><tbody>';
		foreach ( clay_deliveries() as $k => $l ) {
			$parts = explode( ' (', $l, 2 );
			$html .= '<tr><td>' . esc_html( $parts[0] ) . '</td><td>' . esc_html( $times[ $k ] ) . '</td><td>' . ( clay_rate( $k ) ? esc_html( cw_money( clay_rate( $k ) ) ) : 'Free' ) . '</td></tr>';
		}
		$html .= '</tbody></table>';
		if ( clay_free_over() > 0 ) {
			$html .= '<p class="clay-rates__note">' . cw_icon( 'gift', 18 ) . ' Delivery is free anywhere in Jamaica on orders over ' . esc_html( cw_money( clay_free_over() ) ) . '.</p>';
		}
		return '<div class="clay-rates-wrap">' . $html . '</div>';
	},
) );
