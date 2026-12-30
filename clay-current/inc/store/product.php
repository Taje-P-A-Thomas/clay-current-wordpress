<?php
/**
 * One product, the bag button in the header and the drawer it opens, the newsletter,
 * the delivery rates table and product details for search engines.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- One product ---------- */

cw_block(
	'product',
	array(
		'title'         => 'Product details',
		'description'   => 'Photos, colours, price, stock and add to bag for the product on screen.',
		'icon'          => 'bag',
		'context'       => true,
		'align'         => array( 'wide' ),
		'default_align' => 'wide',
		'render'        => function ( $a, $content, $block ) {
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
				$html .= '<figure class="clay-gallery__shot' . ( $on ? ' is-on' : '' ) . '" data-shot="' . esc_attr( $vkey ) . '">' . wp_get_attachment_image(
					$img,
					'large',
					false,
					array(
						'data-full' => wp_get_attachment_image_url( $img, 'full' ),
						'loading'   => $n ? 'lazy' : 'eager',
						'sizes'     => '(max-width: 900px) 100vw, 55vw',
					)
				) . '</figure>';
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
	)
);

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'clay/v1',
			'/products',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => function ( WP_REST_Request $r ) {
					$f     = clay_filters_from( $r->get_query_params() );
					$posts = clay_query( $f );
					return array(
						'count' => count( $posts ),
						'label' => clay_count_label( count( $posts ) ),
						'html'  => clay_grid_html( $posts ),
					);
				},
			)
		);
	}
);

/* ---------- The bag button in the header, and the drawer it opens ---------- */

cw_block(
	'cart-button',
	array(
		'title'  => 'Bag button',
		'icon'   => 'bag',
		'render' => function () {
			$n = clay_bag_count();
			return '<button type="button" class="clay-bag-btn" data-clay-open-cart aria-label="' . esc_attr( $n ? sprintf( 'Open your bag, %d %s', $n, 1 === $n ? 'item' : 'items' ) : 'Open your bag' ) . '">' . cw_icon( 'bag', 22 ) . '<span class="clay-bag-btn__count" data-clay-count-badge' . ( $n ? '' : ' hidden' ) . '>' . (int) $n . '</span></button>';
		},
	)
);

add_action(
	'wp_footer',
	function () {
		$checkout = clay_checkout_url();
		echo '<div class="clay-drawer" data-clay-drawer hidden><div class="clay-drawer__scrim" data-clay-close-cart></div>';
		echo '<aside class="clay-drawer__panel" role="dialog" aria-modal="true" aria-labelledby="clay-drawer-title" tabindex="-1">';
	echo '<header class="clay-drawer__head"><h2 id="clay-drawer-title">Your bag</h2><button type="button" class="clay-drawer__x" data-clay-close-cart aria-label="Close your bag">' . cw_icon( 'close', 22 ) . '</button></header>'; // phpcs:ignore
		echo '<div class="clay-ship" data-clay-ship></div>';
		echo '<div class="clay-drawer__body" data-clay-lines><p class="clay-drawer__empty">Your bag is empty.</p></div>';
		echo '<footer class="clay-drawer__foot" data-clay-foot hidden><div class="clay-drawer__sub"><span>Subtotal</span><strong data-clay-subtotal></strong></div><p class="clay-drawer__fine">Delivery is worked out at checkout.</p><a class="cw-btn cw-btn--block" href="' . esc_url( $checkout ) . '">Checkout</a></footer>';
		echo '</aside></div>';
		echo '<div class="clay-toast" data-clay-toast role="status" aria-live="polite"></div>';
	}
);

/* ---------- Newsletter ---------- */

cw_register_form(
	'news',
	array(
		'post_type' => 'clay_sub',
		'lookup'    => false, // Newsletter sign-ups have nothing to check.
		'tones'     => array( 'new' => 'success' ),
		'label'     => 'Newsletter',
		'singular'  => 'Subscriber',
		'icon'      => 'dashicons-megaphone',
		'statuses'  => array(
			'new'          => 'Subscribed',
			'unsubscribed' => 'Unsubscribed',
		),
		'columns'   => array( 'email' ),
		'fields'    => array(
			'email' => array(
				'label'    => 'Email',
				'type'     => 'email',
				'required' => true,
				'error'    => 'Please enter your email.',
			),
		),
		'validate'  => function ( $d ) {
			$dupe = get_posts(
				array(
					'post_type'   => 'clay_sub',
					'numberposts' => 1,
					'fields'      => 'ids',
					'meta_key'    => '_cw_email',
					'meta_value'  => $d['email'],
				)
			);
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
	)
);

cw_block(
	'newsletter',
	array(
		'title'    => 'Newsletter signup',
		'icon'     => 'mail',
		'controls' => array(
			'button' => array(
				'type'    => 'text',
				'label'   => 'Button text',
				'default' => 'Join the list',
			),
		),
		'render'   => function ( $a ) {
			return '<form class="clay-news" data-cw-form="news" novalidate><div class="cw-f" data-field="email"><label for="clay-news-email" class="screen-reader-text">Email</label><input id="clay-news-email" type="email" name="email" placeholder="Your email address" autocomplete="email" required><span class="cw-f__error" role="alert"></span></div>' . cw_form_traps() . '<button class="cw-btn" type="submit">' . esc_html( $a['button'] ? $a['button'] : 'Join the list' ) . '</button><p class="cw-form__status" aria-live="polite"></p></form>';
		},
	)
);

/* ---------- Search engines ---------- */

add_filter(
	'cw_og_image',
	function () {
		return cw_img( 'hero', 'large' );
	}
);

add_filter(
	'cw_schema',
	function ( $graph ) {
		$store                       = cw_schema_business( 'Store' );
		$store['priceRange']         = '$$';
		$store['currenciesAccepted'] = cw_biz( 'currency_code' );
		$graph[]                     = $store;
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
				'brand'       => array(
					'@type' => 'Brand',
					'name'  => cw_biz( 'name' ),
				),
				'offers'      => $offers,
			);
		}
		return $graph;
	}
);

/* Delivery prices from Business details, so the help page never goes out of date. */
cw_block(
	'delivery-rates',
	array(
		'title'  => 'Delivery prices',
		'icon'   => 'truck',
		'render' => function () {
			$times = array(
				'kingston' => 'Next working day',
				'island'   => '2 to 4 working days',
				'pickup'   => 'Ready in 1 working day',
			);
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
	)
);
