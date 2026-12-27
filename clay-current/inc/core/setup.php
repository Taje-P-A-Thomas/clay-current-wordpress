<?php
/**
 * One-time setup. The first time the theme is switched on, it builds the whole site:
 * images, pages, content, menu, business details and the home page setting.
 * It runs once and never overwrites anything that already exists.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'after_switch_theme', 'cw_run_setup' );

/* Safety net: if activation happened somewhere the hook didn't fire, finish setup on the next admin visit. */
add_action(
	'admin_init',
	function () {
		if ( ! get_option( CW_PFX . '_setup_done' ) && current_user_can( 'manage_options' ) ) {
			cw_run_setup();
		}
	}
);

function cw_run_setup() {
	if ( get_option( CW_PFX . '_setup_done' ) || ! function_exists( 'cw_site_data' ) ) {
		return;
	}
	update_option( CW_PFX . '_setup_done', time() );
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 300 ); // phpcs:ignore
	}
	$site = cw_site_data();

	if ( ! get_option( 'permalink_structure' ) ) {
		update_option( 'permalink_structure', '/%postname%/' );
	}
	// Reload the rewrite rules in this request too, so menu links get clean addresses.
	global $wp_rewrite;
	$wp_rewrite->init();
	if ( in_array( get_option( 'blogname' ), array( '', 'My WordPress Blog', 'My WordPress Website', 'My Blog', 'WordPress' ), true ) && ! empty( $site['name'] ) ) {
		update_option( 'blogname', $site['name'] );
	}
	if ( in_array( get_option( 'blogdescription' ), array( '', 'Just another WordPress site' ), true ) && ! empty( $site['tagline'] ) ) {
		update_option( 'blogdescription', $site['tagline'] );
	}
	if ( ! get_option( 'timezone_string' ) && 0 == get_option( 'gmt_offset' ) && ! empty( $site['timezone'] ) ) { // phpcs:ignore
		update_option( 'timezone_string', $site['timezone'] );
	}

	// WordPress's untouched sample content goes to the bin (it can be restored from there).
	foreach ( array( array( 'sample-page', 'page' ), array( 'hello-world', 'post' ), array( 'privacy-policy', 'page' ) ) as $sample ) {
		$p = get_page_by_path( $sample[0], OBJECT, $sample[1] );
		if ( $p && $p->post_date === $p->post_modified && 'draft' !== $p->post_status ) {
			wp_trash_post( $p->ID );
		}
	}

	// Business details.
	if ( ! get_option( CW_PFX . '_biz' ) && ! empty( $site['biz'] ) ) {
		update_option( CW_PFX . '_biz', wp_parse_args( $site['biz'], cw_biz_defaults() ) );
		cw_biz( 'reset' );
	}

	// Images into the Media Library.
	if ( ! empty( $site['images'] ) ) {
		cw_import_images( $site['images'] );
	}

	// Categories and other groupings.
	if ( ! empty( $site['terms'] ) ) {
		foreach ( $site['terms'] as $tax => $terms ) {
			foreach ( $terms as $slug => $name ) {
				if ( ! term_exists( $slug, $tax ) ) {
					wp_insert_term( $name, $tax, array( 'slug' => $slug ) );
				}
			}
		}
	}

	// Content (dishes, products, listings, posts...).
	$item_ids = array();
	$order    = 0;
	foreach ( (array) ( isset( $site['items'] ) ? $site['items'] : array() ) as $item ) {
		++$order;
		$existing = get_page_by_path( $item['slug'], OBJECT, $item['type'] );
		if ( $existing ) {
			$item_ids[ $item['slug'] ] = $existing->ID;
			continue;
		}
		$content = isset( $item['content'] ) ? $item['content'] : '';
		$id      = wp_insert_post(
			array(
				'post_type'    => $item['type'],
				'post_status'  => 'publish',
				'post_title'   => $item['title'],
				'post_name'    => $item['slug'],
				'post_excerpt' => isset( $item['excerpt'] ) ? $item['excerpt'] : '',
				'post_content' => $content,
				'menu_order'   => isset( $item['order'] ) ? $item['order'] : $order,
				'post_date'    => isset( $item['date'] ) ? $item['date'] : current_time( 'mysql' ),
			)
		);
		if ( ! $id || is_wp_error( $id ) ) {
			continue;
		}
		$item_ids[ $item['slug'] ] = $id;
		if ( ! empty( $item['image'] ) && cw_img_id( $item['image'] ) ) {
			set_post_thumbnail( $id, cw_img_id( $item['image'] ) );
		}
		if ( ! empty( $item['terms'] ) ) {
			foreach ( $item['terms'] as $tax => $slugs ) {
				wp_set_object_terms( $id, (array) $slugs, $tax );
			}
		}
		if ( ! empty( $item['gallery'] ) ) {
			$gids = array_filter( array_map( 'cw_img_id', $item['gallery'] ) );
			update_post_meta( $id, '_cw_gallery', implode( ',', $gids ) );
		}
		if ( ! empty( $item['meta'] ) ) {
			foreach ( $item['meta'] as $k => $v ) {
				update_post_meta( $id, '_cw_' . $k, $v );
			}
		}
	}
	// Links between items, written as "@item:slug" (for example a listing's agent).
	foreach ( $item_ids as $id ) {
		foreach ( get_post_meta( $id ) as $k => $vals ) {
			if ( 0 === strpos( $k, '_cw_' ) && is_string( $vals[0] ) && 0 === strpos( $vals[0], '@item:' ) ) {
				$slug = substr( $vals[0], 6 );
				update_post_meta( $id, $k, isset( $item_ids[ $slug ] ) ? $item_ids[ $slug ] : '' );
			}
		}
	}

	// Pages built from the theme's page patterns.
	$page_ids = array();
	foreach ( $site['pages'] as $slug => $page ) {
		$existing = get_page_by_path( $slug );
		if ( $existing ) {
			$page_ids[ $slug ] = $existing->ID;
			continue;
		}
		$page_ids[ $slug ] = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => $page['title'],
				'post_name'    => $slug,
				'post_excerpt' => isset( $page['excerpt'] ) ? $page['excerpt'] : '',
				'post_content' => isset( $page['pattern'] ) ? cw_pattern_markup( $page['pattern'] ) : '',
				'menu_order'   => count( $page_ids ),
				'meta_input'   => isset( $page['template'] ) ? array( '_wp_page_template' => $page['template'] ) : array(),
			)
		);
	}
	if ( ! empty( $site['front'] ) && ! empty( $page_ids[ $site['front'] ] ) && ! is_wp_error( $page_ids[ $site['front'] ] ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $page_ids[ $site['front'] ] );
	}
	if ( ! empty( $site['posts_page'] ) && ! empty( $page_ids[ $site['posts_page'] ] ) ) {
		update_option( 'page_for_posts', $page_ids[ $site['posts_page'] ] );
	}

	// The header menu.
	if ( ! empty( $site['menu'] ) && ! get_option( CW_PFX . '_nav_id' ) ) {
		$links = array();
		foreach ( $site['menu'] as $m ) {
			list( $label, $target ) = $m;
			if ( isset( $page_ids[ $target ] ) && ! is_wp_error( $page_ids[ $target ] ) ) {
				$pid     = $page_ids[ $target ];
				$links[] = '<!-- wp:navigation-link ' . wp_json_encode(
					array(
						'label' => $label,
						'type'  => 'page',
						'id'    => $pid,
						'url'   => get_permalink( $pid ),
						'kind'  => 'post-type',
					),
					JSON_UNESCAPED_SLASHES
				) . ' /-->';
			} else {
				$links[] = '<!-- wp:navigation-link ' . wp_json_encode(
					array(
						'label' => $label,
						'url'   => home_url( $target ),
						'kind'  => 'custom',
					),
					JSON_UNESCAPED_SLASHES
				) . ' /-->';
			}
		}
		$nav = wp_insert_post(
			array(
				'post_type'    => 'wp_navigation',
				'post_status'  => 'publish',
				'post_title'   => $site['name'] . ' menu',
				'post_content' => implode( "\n", $links ),
			)
		);
		if ( $nav && ! is_wp_error( $nav ) ) {
			update_option( CW_PFX . '_nav_id', $nav );
		}
	}

	if ( function_exists( 'cw_site_after_setup' ) ) {
		cw_site_after_setup( $page_ids, $item_ids );
	}
	flush_rewrite_rules( false );
}
