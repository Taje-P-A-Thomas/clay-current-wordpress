<?php
/**
 * Clay & Current: concept ceramics shop theme by Tajé Thomas.
 * Shared engine in inc/core (forms, settings, blocks, setup); the shop itself in inc/store.php.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
define( 'CW_VER', '1.1.0' );
define( 'CW_PFX', 'clay' );
define( 'CW_NAME', 'Clay & Current' );
define( 'CW_DIR', get_template_directory() );
define( 'CW_URI', get_template_directory_uri() );
define( 'CW_CHECK_PAGE', 'studio' );
define( 'CW_THEME_COLOR', '#f6f1ea' );

require CW_DIR . '/inc/core.php';
require CW_DIR . '/inc/store.php';
require CW_DIR . '/inc/content.php';
