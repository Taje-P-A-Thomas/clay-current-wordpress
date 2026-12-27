<?php
/**
 * Shared engine for this theme: settings, content types, forms, blocks, media and setup.
 * Each part is in its own file so it is easy to read and change.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require CW_DIR . '/inc/core/icons.php';
require CW_DIR . '/inc/core/helpers.php';
require CW_DIR . '/inc/core/settings.php';
require CW_DIR . '/inc/core/fields.php';
require CW_DIR . '/inc/core/blocks.php';
require CW_DIR . '/inc/core/inbox.php';
require CW_DIR . '/inc/core/media.php';
require CW_DIR . '/inc/core/seo.php';
require CW_DIR . '/inc/core/setup.php';

add_action(
	'after_setup_theme',
	function () {
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'editor-styles' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
		add_editor_style( array( 'assets/css/core.css', 'assets/css/site.css' ) );
	}
);

/* Styles load on the site and in the editor, so what you edit looks like the live site. */
add_action(
	'enqueue_block_assets',
	function () {
		wp_enqueue_style( 'cw-core', CW_URI . '/assets/css/core.css', array(), CW_VER );
		wp_enqueue_style( 'cw-site', CW_URI . '/assets/css/site.css', array( 'cw-core' ), CW_VER );
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_script(
			'cw-core',
			CW_URI . '/assets/js/core.js',
			array(),
			CW_VER,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
		wp_localize_script(
			'cw-core',
			'cwData',
			array(
				'rest'     => esc_url_raw( rest_url( CW_PFX . '/v1/' ) ),
				'nonce'    => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
				'currency' => cw_biz( 'currency_symbol' ),
				'home'     => home_url( '/' ),
			)
		);
		if ( file_exists( CW_DIR . '/assets/js/site.js' ) ) {
			wp_enqueue_script(
				'cw-site',
				CW_URI . '/assets/js/site.js',
				array( 'cw-core' ),
				CW_VER,
				array(
					'strategy'  => 'defer',
					'in_footer' => true,
				)
			);
		}
	}
);

/* Lets the stylesheet know JavaScript is on, so scroll animations never hide content without it. */
add_action(
	'wp_head',
	function () {
		echo "<script>document.documentElement.classList.add('js');</script>\n";
	},
	0
);

/* Use this theme's menu in the header even when the site has other menus. */
add_filter(
	'render_block_data',
	function ( $block ) {
		if ( 'core/navigation' === $block['blockName'] && empty( $block['attrs']['ref'] ) ) {
			$id = (int) get_option( CW_PFX . '_nav_id' );
			if ( $id && 'publish' === get_post_status( $id ) ) {
				$block['attrs']['ref'] = $id;
			}
		}
		return $block;
	}
);

add_action(
	'init',
	function () {
		register_block_pattern_category( CW_PFX . '-sections', array( 'label' => CW_NAME . ': ' . __( 'sections', 'default' ) ) );
		register_block_pattern_category( CW_PFX . '-pages', array( 'label' => CW_NAME . ': ' . __( 'pages', 'default' ) ) );
	}
);
