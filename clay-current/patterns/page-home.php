<?php
/**
 * Title: Home page
 * Slug: clay-current/page-home
 * Categories: clay-pages
 */
?>
<!-- wp:group {"align":"full","className":"clay-hero","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull clay-hero"><!-- wp:columns {"verticalAlignment":"center","align":"wide","className":"clay-hero__cols"} -->
<div class="wp-block-columns are-vertically-aligned-center alignwide clay-hero__cols"><!-- wp:column {"verticalAlignment":"center","width":"44%","className":"clay-hero__copy"} -->
<div class="wp-block-column is-vertically-aligned-center clay-hero__copy" style="flex-basis:44%"><!-- wp:paragraph {"className":"eyebrow"} -->
<p class="eyebrow">Kingston ceramics studio</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":1,"className":"clay-hero__title"} -->
<h1 class="wp-block-heading clay-hero__title">Made by hand, <em>for the everyday table.</em></h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"clay-hero__lede"} -->
<p class="clay-hero__lede">Mugs, bowls and vases thrown on the wheel in our Hope Road studio, glazed in colours borrowed from the island: sea ink, cane sand, bush sage.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/shop/' ) ); ?>">Shop the collection</a></div>
<!-- /wp:button --><!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/studio/' ) ); ?>">Visit the studio</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->

<!-- wp:paragraph {"className":"clay-hero__tag"} -->
<p class="clay-hero__tag">Next kiln opening: first Saturday of the month</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"center","className":"clay-hero__media"} -->
<div class="wp-block-column is-vertically-aligned-center clay-hero__media">
<?php
echo cw_image_block(
	'hero',
	'Handmade vases, mugs and bowls on a studio shelf in soft afternoon light',
	array(
		'class' => 'clay-hero__img',
		'size'  => 'full',
		'align' => '',
	)
);
?>
</div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"perks-wrap","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull perks-wrap"><!-- wp:group {"align":"wide","className":"perks","layout":{"type":"grid","minimumColumnWidth":"16rem"}} -->
<div class="wp-block-group alignwide perks"><!-- wp:paragraph {"className":"perk"} -->
<p class="perk"><strong>Thrown by hand</strong> in Kingston</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"className":"perk"} -->
<p class="perk"><strong>Food-safe glazes</strong>, lead-free</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"className":"perk"} -->
<p class="perk"><strong>Free delivery</strong> over J$15,000</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"className":"perk"} -->
<p class="perk"><strong>30-day returns</strong> on everything</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"section","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull section"><!-- wp:group {"className":"section-head","layout":{"type":"constrained"}} -->
<div class="wp-block-group section-head"><!-- wp:paragraph {"className":"eyebrow"} -->
<p class="eyebrow">Shop by category</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">Something for every shelf</h2>
<!-- /wp:heading --></div>
<!-- /wp:group -->

<!-- wp:clay/categories {"align":"wide"} /--></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"section section--tight","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull section section--tight"><!-- wp:clay/products {"show":"featured","count":4,"heading":"Studio favourites","align":"wide"} /--></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"section section--alt","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull section section--alt"><!-- wp:columns {"verticalAlignment":"center","align":"wide","className":"story"} -->
<div class="wp-block-columns are-vertically-aligned-center alignwide story"><!-- wp:column {"verticalAlignment":"center"} -->
<div class="wp-block-column is-vertically-aligned-center">
<?php
echo cw_image_block(
	'kiln',
	'Pieces stacked on shelves inside the kiln, glowing with heat',
	array(
		'class' => 'rounded reveal',
		'size'  => 'large',
		'align' => '',
	)
);
?>
</div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"center","className":"story__copy"} -->
<div class="wp-block-column is-vertically-aligned-center story__copy"><!-- wp:paragraph {"className":"eyebrow"} -->
<p class="eyebrow">From the studio</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">Every piece goes through the fire twice</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Each mug and bowl is thrown on the wheel, trimmed the next day, then fired to 1000°C. We dip it in glaze by hand and fire it again, this time to 1240°C, where the clay turns to stone.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>That second firing is why our pieces are tough enough for the dishwasher, and why no two glazes ever come out quite the same.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"className":"link-arrow"} -->
<p class="link-arrow"><a href="<?php echo esc_url( home_url( '/studio/' ) ); ?>">Meet the studio</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"section","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull section"><!-- wp:clay/products {"show":"newest","count":4,"heading":"Just out of the kiln","align":"wide"} /--></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"section section--flush-top","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull section section--flush-top"><!-- wp:group {"align":"wide","className":"lookbook"} -->
<div class="wp-block-group alignwide lookbook">
<?php
echo cw_image_block(
	'table',
	'A table set with ceramic plates, bowls and linen napkins seen from above',
	array(
		'class' => 'lookbook__img',
		'size'  => 'full',
		'align' => '',
	)
);
?>

<!-- wp:group {"className":"lookbook__card","layout":{"type":"constrained"}} -->
<div class="wp-block-group lookbook__card"><!-- wp:paragraph {"className":"eyebrow"} -->
<p class="eyebrow">The table edit</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">Set a table worth staying at</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Harbour plates, Ripple bowls and linen napkins, glazed and dyed to sit together.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/shop/?cat=tableware' ) ); ?>">Shop tableware</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"section section--tight","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull section section--tight"><!-- wp:clay/products {"show":"sale","count":4,"heading":"On sale while the batch lasts","align":"wide"} /--></div>
<!-- /wp:group -->
