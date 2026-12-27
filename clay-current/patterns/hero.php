<?php
/**
 * Title: Shop hero
 * Slug: clay-current/hero
 * Categories: clay-sections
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
