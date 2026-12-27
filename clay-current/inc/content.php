<?php
/**
 * Everything the theme builds on first activation: the studio's details, products, photos,
 * pages and header menu. Edit any of it afterwards in the dashboard.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The demo products: slug => details. Colours are "name => stock". */
function clay_demo_products() {
	return array(
		'ember-mug'       => array(
			'Ember Mug',
			'drinkware',
			4800,
			0,
			'bestseller',
			1,
			array(
				'Charcoal'   => 14,
				'Terracotta' => 9,
			),
			'2026-09-02',
			'A wide, heavy mug with a thumb rest, glazed inside and left raw at the foot.',
			'Thrown on the wheel in our Kingston studio, then trimmed so it sits low and steady on the table. The thumb rest is pressed in by hand, so no two are quite the same. Most mornings in the studio start with one of these.',
			array( 'Holds: 350 ml', 'Size: 9 cm tall, 8.5 cm across', 'Clay: Stoneware, fired to 1240°C', 'Made: Thrown by hand in Kingston' ),
		),
		'tide-mug'        => array(
			'Tide Mug',
			'drinkware',
			4200,
			0,
			'new',
			0,
			array(
				'Cream' => 12,
				'Ink'   => 6,
				'Sage'  => 2,
			),
			'2026-11-20',
			'A tall, straight mug for long coffees, in three of our newest glazes.',
			'Our answer to the mug that goes cold too fast: taller and narrower, with walls thick enough to hold the heat. The glaze breaks lighter over the rim where it runs thin in the kiln.',
			array( 'Holds: 300 ml', 'Size: 10 cm tall, 7.5 cm across', 'Clay: Stoneware', 'Made: Thrown by hand in Kingston' ),
		),
		'stone-pitcher'   => array(
			'Stone Pitcher',
			'drinkware',
			9500,
			0,
			'',
			0,
			array(
				'Charcoal' => 4,
				'Cream'    => 7,
			),
			'2026-08-14',
			'A one-litre jug with a pulled handle and a lip that pours clean.',
			'For sorrel at Christmas, lemonade in July and flowers the rest of the year. The handle is pulled from the same clay as the body, so it shrinks with it in the kiln and stays strong.',
			array( 'Holds: 1 litre', 'Size: 19 cm tall', 'Clay: Stoneware', 'Made: Thrown and pulled by hand' ),
		),
		'speckle-bowl'    => array(
			'Speckle Serving Bowl',
			'tableware',
			8800,
			0,
			'',
			1,
			array(
				'Cream' => 8,
				'Sand'  => 5,
			),
			'2026-07-30',
			'A generous serving bowl in speckled clay, big enough for rice and peas for six.',
			'The speckles are iron in the clay body, coming up through the glaze in the heat of the kiln. We wax the foot ring by hand so it never scratches your table.',
			array( 'Size: 28 cm across, 9 cm deep', 'Holds: Around 2.5 litres', 'Clay: Speckled stoneware', 'Made: Thrown by hand in Kingston' ),
		),
		'ripple-bowl'     => array(
			'Ripple Bowl',
			'tableware',
			6500,
			5200,
			'',
			0,
			array(
				'Ink'  => 10,
				'Sage' => 11,
			),
			'2026-06-18',
			'Everyday bowls with a gentle ripple under the rim, for soup, salad or ackee.',
			'The ripple comes from a wooden rib dragged up the wall while the bowl spins. It catches the glaze and gives each bowl its own tide line. Twenty percent off while this batch lasts.',
			array( 'Size: 18 cm across, 7 cm deep', 'Holds: 700 ml', 'Clay: Stoneware', 'Made: Thrown by hand in Kingston' ),
		),
		'harbour-plates'  => array(
			'Harbour Dinner Plates, set of 4',
			'tableware',
			14500,
			0,
			'bestseller',
			1,
			array(
				'Cream' => 6,
				'Ink'   => 3,
			),
			'2026-05-12',
			'Four wide-rimmed dinner plates that stack neatly and go from oven to table.',
			'Named for the view from our first studio over Kingston Harbour. A wide rim frames the food, and the glaze is tough enough for knives and the dishwasher.',
			array( 'Size: 27 cm across', 'Set: Four plates', 'Clay: Stoneware', 'Safe in: Dishwasher, microwave and oven' ),
		),
		'salt-cellar'     => array(
			'Salt Cellar & Teak Spoon',
			'tableware',
			3200,
			0,
			'',
			0,
			array( 'Sand' => 20 ),
			'2026-04-02',
			'A small lidless cellar for sea salt, with a spoon carved from Jamaican teak.',
			'Every kitchen in the studio has one by the stove. The spoon is carved for us by a woodworker in Spanish Town from offcuts of local teak.',
			array( 'Size: 9 cm across', 'Spoon: Carved teak, 9 cm', 'Clay: Stoneware' ),
		),
		'dune-vase'       => array(
			'Dune Vase',
			'vases',
			11800,
			0,
			'limited',
			1,
			array(
				'Charcoal'   => 3,
				'Sand'       => 5,
				'Terracotta' => 0,
			),
			'2026-10-08',
			'A tall vase with a soft, sloping shoulder, made in small batches of twelve.',
			'We throw the Dune Vase in two parts and join them while the clay is soft, which gives it that drifting shoulder. Lovely empty, better with a single stem of heliconia.',
			array( 'Size: 32 cm tall', 'Opening: 4 cm', 'Clay: Stoneware, watertight', 'Made: Thrown in two parts and joined' ),
		),
		'pebble-bud-vase' => array(
			'Pebble Bud Vase',
			'vases',
			3900,
			0,
			'new',
			0,
			array(
				'Blush' => 3,
				'Cream' => 9,
				'Sage'  => 7,
			),
			'2026-11-28',
			'A pocket-sized bud vase for one flower, or three of them in a row down the table.',
			'Made from the last of the clay at the end of a day at the wheel. Small enough for a windowsill, steady enough not to tip.',
			array( 'Size: 12 cm tall', 'Opening: 1.5 cm', 'Clay: Stoneware, watertight' ),
		),
		'fern-planter'    => array(
			'Fern Planter',
			'vases',
			7200,
			0,
			'',
			0,
			array(
				'Cream'      => 6,
				'Terracotta' => 8,
			),
			'2026-03-21',
			'A planter with a drainage hole and a tray fired in one piece, so it never leaks on the shelf.',
			'For ferns, snake plants and anything that likes a bright corner. The tray is joined to the pot before firing, so water drains away but never escapes onto your furniture.',
			array( 'Size: 16 cm tall, 17 cm across', 'Fits: Plants in pots up to 14 cm', 'Drainage: Hole with built-in tray' ),
		),
		'clay-candle'     => array(
			'Pimento & Fig Candle',
			'home',
			5200,
			0,
			'new',
			0,
			array(
				'Blush'    => 15,
				'Charcoal' => 10,
			),
			'2026-12-01',
			'A soy wax candle poured into one of our tumblers, scented with pimento leaf and green fig.',
			'Poured by hand in small batches. When it\'s burned down, wash out the tumbler and keep it for pens, brushes or a little cutting from the garden.',
			array( 'Burn time: About 45 hours', 'Wax: Soy, with a cotton wick', 'Scent: Pimento leaf, green fig, cedar' ),
		),
		'linen-napkins'   => array(
			'Linen Napkins, set of 4',
			'home',
			5600,
			4500,
			'',
			0,
			array(
				'Blush' => 12,
				'Sage'  => 10,
				'Sand'  => 8,
			),
			'2026-02-10',
			'Stonewashed linen napkins dyed to match our glazes. Soft from the first wash.',
			'Cut and hemmed for us in Montego Bay and dyed in small lots, so the colours sit right next to our plates and bowls.',
			array( 'Size: 45 × 45 cm', 'Set: Four napkins', 'Fabric: 100% stonewashed linen' ),
		),
	);
}

function cw_site_data() {
	$hours = array(
		'mon' => array(
			'open'   => '10:00',
			'close'  => '18:00',
			'closed' => true,
		),
		'tue' => array(
			'open'   => '10:00',
			'close'  => '18:00',
			'closed' => false,
		),
		'wed' => array(
			'open'   => '10:00',
			'close'  => '18:00',
			'closed' => false,
		),
		'thu' => array(
			'open'   => '10:00',
			'close'  => '18:00',
			'closed' => false,
		),
		'fri' => array(
			'open'   => '10:00',
			'close'  => '19:00',
			'closed' => false,
		),
		'sat' => array(
			'open'   => '10:00',
			'close'  => '17:00',
			'closed' => false,
		),
		'sun' => array(
			'open'   => '11:00',
			'close'  => '15:00',
			'closed' => true,
		),
	);

	$care = array(
		'drinkware' => 'Dishwasher and microwave safe. Avoid sudden changes in temperature, like pouring boiling water into a cold mug straight from the fridge.',
		'tableware' => 'Dishwasher, microwave and oven safe up to 200°C. Hand washing keeps the glaze glossy for longer.',
		'vases'     => 'Wipe clean with a damp cloth. The inside is glazed and watertight; change the water every few days.',
		'home'      => 'Candles: trim the wick to 5 mm before each burn and never leave a flame unattended. Linen: machine wash at 40°C, dry flat, iron while damp.',
	);

	$images = array(
		'hero'  => 'Handmade vases, mugs and bowls on a studio shelf in soft afternoon light',
		'kiln'  => 'Pieces stacked on shelves inside the kiln, glowing with heat',
		'table' => 'A table set with ceramic plates, bowls and linen napkins seen from above',
	);
	$items  = array();
	foreach ( clay_demo_products() as $slug => $p ) {
		list( $title, $cat, $price, $sale, $badge, $featured, $colours, $date, $excerpt, $story, $details ) = $p;
		$lines   = array();
		$gallery = array();
		foreach ( $colours as $name => $stock ) {
			$key            = 'p-' . $slug . '-' . sanitize_title( $name );
			$images[ $key ] = $title . ' in ' . strtolower( $name );
			$lines[]        = $name . ' | ' . $stock;
			$gallery[]      = $key;
		}
		$meta = array(
			'price'    => $price,
			'variants' => implode( "\n", $lines ),
			'details'  => implode( "\n", $details ),
			'care'     => $care[ $cat ],
			'badge'    => $badge,
			'featured' => $featured,
		);
		if ( $sale ) {
			$meta['sale_price'] = $sale;
		}
		$items[] = array(
			'type'    => 'clay_product',
			'title'   => $title,
			'slug'    => $slug,
			'excerpt' => $excerpt,
			'content' => "<!-- wp:paragraph -->\n<p>" . esc_html( $story ) . "</p>\n<!-- /wp:paragraph -->",
			'meta'    => $meta,
			'terms'   => array( 'clay_cat' => $cat ),
			'image'   => $gallery[0],
			'date'    => $date . ' 10:00:00',
		);
	}

	return array(
		'name'     => 'Clay & Current',
		'tagline'  => 'Handmade ceramics from Kingston',
		'timezone' => 'America/Jamaica',
		'biz'      => array(
			'name'            => 'Clay & Current',
			'phone'           => '(876) 555-0177',
			'whatsapp'        => '18765550177',
			'email'           => 'studio@clayandcurrent.example',
			'address'         => 'Unit 3, Hope Road Studios',
			'city'            => 'Kingston',
			'country'         => 'Jamaica',
			'currency_symbol' => 'J$',
			'currency_code'   => 'JMD',
			'instagram'       => 'https://instagram.com/',
			'facebook'        => 'https://facebook.com/',
			'hours'           => $hours,
			'hours_note'      => 'Studio shop and collections. Kiln openings are on the first Saturday of the month.',
			'free_over'       => 15000,
			'rate_kingston'   => 900,
			'rate_island'     => 1800,
		),
		'images'   => $images,
		'terms'    => array(
			'clay_cat' => array(
				'tableware' => 'Tableware',
				'drinkware' => 'Drinkware',
				'vases'     => 'Vases & planters',
				'home'      => 'Candles & linen',
			),
		),
		'items'    => $items,
		'pages'    => array(
			'home'     => array(
				'title'    => 'Home',
				'pattern'  => 'page-home',
				'template' => 'page-full',
				'excerpt'  => 'Handmade stoneware for everyday tables, thrown and glazed in a small studio in Kingston, Jamaica.',
			),
			'shop'     => array(
				'title'    => 'Shop',
				'pattern'  => 'page-shop',
				'template' => 'page-full',
				'excerpt'  => 'Mugs, bowls, plates, vases and more, handmade in Kingston. Filter by colour, category and price.',
			),
			'studio'   => array(
				'title'    => 'Studio',
				'pattern'  => 'page-studio',
				'template' => 'page-full',
				'excerpt'  => 'Meet the small Kingston studio behind Clay & Current, and visit us on Hope Road.',
			),
			'help'     => array(
				'title'    => 'Delivery & care',
				'pattern'  => 'page-help',
				'template' => 'page-full',
				'excerpt'  => 'Delivery across Jamaica, returns and how to look after handmade ceramics.',
			),
			'checkout' => array(
				'title'    => 'Checkout',
				'pattern'  => 'page-checkout',
				'template' => 'page-full',
				'excerpt'  => 'Review your bag and place your order.',
			),
		),
		'front'    => 'home',
		'menu'     => array(
			array( 'Shop all', 'shop' ),
			array( 'Tableware', '/shop/?cat=tableware' ),
			array( 'Vases', '/shop/?cat=vases' ),
			array( 'Studio', 'studio' ),
			array( 'Delivery & care', 'help' ),
		),
	);
}

/* After setup, link each colour to its photo so the shop can swap pictures. */
function cw_site_after_setup( $page_ids, $item_ids ) {
	foreach ( clay_demo_products() as $slug => $p ) {
		if ( empty( $item_ids[ $slug ] ) ) {
			continue;
		}
		$id   = $item_ids[ $slug ];
		$vars = clay_variants( $id );
		foreach ( $vars as $k => $v ) {
			if ( ! $v['image'] ) {
				$vars[ $k ]['image'] = cw_img_id( 'p-' . $slug . '-' . $k );
			}
		}
		clay_save_variants( $id, $vars );
		delete_post_meta( $id, '_cw_gallery' );
	}
}
