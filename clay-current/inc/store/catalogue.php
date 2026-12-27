<?php
/**
 * Product cards and the catalogue: live filters, sorting and the shop grid.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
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
	$labels = array(
		'new'        => 'New',
		'bestseller' => 'Bestseller',
		'limited'    => 'Small batch',
	);
	$badge  = cw_meta( $id, 'badge' );
	if ( $badge && isset( $labels[ $badge ] ) ) {
		$badges .= '<span class="clay-badge">' . esc_html( $labels[ $badge ] ) . '</span>';
	}
	$url   = get_permalink( $id );
	$html  = '<article class="clay-card reveal reveal-d' . ( $i % 4 ) . '"><div class="clay-card__frame">';
	$html .= '<a class="clay-card__media" href="' . esc_url( $url ) . '" tabindex="-1" aria-hidden="true">';
	$html .= $img_id ? wp_get_attachment_image(
		$img_id,
		'medium_large',
		false,
		array(
			'class'   => 'clay-card__img',
			'loading' => 'lazy',
			'sizes'   => '(max-width: 700px) 50vw, 25vw',
		)
	) : '<span class="cw-noimg"></span>';
	if ( $second && $second !== $img_id ) {
		$html .= wp_get_attachment_image(
			$second,
			'medium_large',
			false,
			array(
				'class'   => 'clay-card__img clay-card__img--alt',
				'loading' => 'lazy',
				'alt'     => '',
				'sizes'   => '(max-width: 700px) 50vw, 25vw',
			)
		);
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
	$f    = wp_parse_args(
		$f,
		array(
			'cat'    => '',
			'colour' => '',
			'max'    => 0,
			'stock'  => false,
			'sort'   => 'featured',
			'sale'   => false,
		)
	);
	$args = array(
		'post_type'   => clay_post_type(),
		'numberposts' => -1,
		'post_status' => 'publish',
	);
	if ( $f['cat'] ) {
		$args['tax_query'] = array(
			array(
				'taxonomy' => clay_cat_tax(),
				'field'    => 'slug',
				'terms'    => sanitize_title( $f['cat'] ),
			),
		);
	}
	$posts = get_posts( $args );
	$posts = array_values(
		array_filter(
			$posts,
			function ( $p ) use ( $f ) {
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
			}
		)
	);
	usort(
		$posts,
		function ( $a, $b ) use ( $f ) {
			switch ( $f['sort'] ) {
				case 'price-asc':
					return clay_price( $a->ID ) <=> clay_price( $b->ID );
				case 'price-desc':
					return clay_price( $b->ID ) <=> clay_price( $a->ID );
				case 'newest':
					$order = strcmp( $b->post_date, $a->post_date );
					return $order ? $order : ( $b->ID <=> $a->ID );
				default:
					$fa    = (int) clay_is_featured( $a->ID );
					$fb    = (int) clay_is_featured( $b->ID );
					$order = $fb <=> $fa;
					return $order ? $order : ( $a->menu_order <=> $b->menu_order );
			}
		}
	);
	return $posts;
}

function clay_sorts() {
	return array(
		'featured'   => 'Featured',
		'newest'     => 'Newest',
		'price-asc'  => 'Price: low to high',
		'price-desc' => 'Price: high to low',
	);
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
	/* translators: %d: number of pieces. */
	return sprintf( _n( '%d piece', '%d pieces', $n, 'default' ), $n );
}

/* The highest product price, rounded up, for the price slider. */
function clay_price_ceiling() {
	$max = 0;
	foreach ( get_posts(
		array(
			'post_type'   => clay_post_type(),
			'numberposts' => -1,
			'fields'      => 'ids',
			'post_status' => 'publish',
		)
	) as $id ) {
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
cw_block(
	'shop',
	array(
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
	)
);

/* A row of products: featured, newest, on sale, a category, or related to the product on screen. */
cw_block(
	'products',
	array(
		'title'         => 'Product row',
		'description'   => 'A row of product cards.',
		'icon'          => 'grid',
		'align'         => array( 'wide', 'full' ),
		'default_align' => 'wide',
		'context'       => true,
		'controls'      => array(
			'show'    => array(
				'type'    => 'select',
				'label'   => 'Show',
				'default' => 'featured',
				'options' => array(
					'featured' => 'Featured',
					'newest'   => 'Newest',
					'sale'     => 'On sale',
					'related'  => 'Related to this product',
				),
			),
			'count'   => array(
				'type'    => 'range',
				'label'   => 'How many',
				'default' => 4,
				'min'     => 2,
				'max'     => 8,
			),
			'heading' => array(
				'type'    => 'text',
				'label'   => 'Heading (optional)',
				'default' => '',
			),
		),
		'render'        => function ( $a, $content, $block ) {
			$count = max( 1, (int) $a['count'] );
			if ( 'related' === $a['show'] ) {
				$id    = cw_block_post_id( $block );
				$cats  = cw_term_slugs( $id, clay_cat_tax() );
				$posts = array_filter(
					clay_query( array( 'cat' => $cats ? $cats[0] : '' ) ),
					function ( $p ) use ( $id ) {
						return $p->ID !== $id;
					}
				);
				if ( count( $posts ) < $count ) {
					$have  = wp_list_pluck( $posts, 'ID' );
					$extra = array_filter(
						clay_query( array( 'sort' => 'featured' ) ),
						function ( $p ) use ( $id, $have ) {
							return $p->ID !== $id && ! in_array( $p->ID, $have, true );
						}
					);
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
	)
);

/* Category tiles with a photo from one of each category's products. */
cw_block(
	'categories',
	array(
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
					$first = get_posts(
						array(
							'post_type'   => clay_post_type(),
							'numberposts' => 1,
							'tax_query'   => array(
								array(
									'taxonomy' => clay_cat_tax(),
									'terms'    => $c->term_id,
								),
							),
						)
					);
					$img   = $first ? (int) get_post_thumbnail_id( $first[0]->ID ) : 0;
				}
				$html .= '<a class="clay-cat reveal reveal-d' . ( $i % 4 ) . '" href="' . esc_url( get_term_link( $c ) ) . '">' . ( $img ? wp_get_attachment_image(
					$img,
					'medium_large',
					false,
					array(
						'loading' => 'lazy',
						'alt'     => '',
					)
				) : '' ) . '<span class="clay-cat__label"><strong>' . esc_html( $c->name ) . '</strong><em>' . esc_html( clay_count_label( $c->count ) ) . '</em></span></a>';
			}
			return $html . '</div>';
		},
	)
);
