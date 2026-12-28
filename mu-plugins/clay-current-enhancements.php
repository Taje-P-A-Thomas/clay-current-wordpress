<?php
/**
 * Plugin Name: Clay & Current enhancements
 * Description: Stronger contrast on section labels and the footer note, no footer social icons that lead nowhere, and an empty bag that shows no subtotal. Built by Taje Thomas.
 * Version: 1.1.0
 * Author: Taje Thomas
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Footer social icons: the demo links point at the bare Instagram and Facebook home pages, so hide them until real profiles are set.
add_filter(
	'option_clay_biz',
	function ( $biz ) {
		if ( ! is_array( $biz ) ) {
			return $biz;
		}
		foreach ( array( 'instagram', 'facebook', 'tiktok' ) as $net ) {
			if ( ! empty( $biz[ $net ] ) && preg_match( '#^https?://(www\.)?(instagram|facebook|tiktok)\.com/?$#i', $biz[ $net ] ) ) {
				$biz[ $net ] = '';
			}
		}
		return $biz;
	}
);

// Section labels in clay on the warm paper background fell just short of easy reading; deepen the clay and drop the footer note fade.
add_action(
	'wp_head',
	function () {
		echo '<style id="clay-current-enhancements">.eyebrow{color:#933f1f}.cw-concept{opacity:1}.news-band__lede{color:#fff}.clay-drawer[hidden],.clay-drawer__foot[hidden]{display:none!important}</style>';
	},
	30
);
