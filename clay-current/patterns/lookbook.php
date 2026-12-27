<?php
/**
 * Title: Table lookbook
 * Slug: clay-current/lookbook
 * Categories: clay-sections
 */
?>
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
