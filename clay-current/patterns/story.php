<?php
/**
 * Title: Studio story
 * Slug: clay-current/story
 * Categories: clay-sections
 */
?>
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
