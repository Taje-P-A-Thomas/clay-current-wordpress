<?php
/**
 * Search-engine and link-preview details: description, social preview tags and
 * structured data (schema.org) so Google understands the business.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'wp_head',
	function () {
		if ( is_singular() && has_excerpt() ) {
			$desc = get_the_excerpt();
		} else {
			$desc = get_bloginfo( 'description' );
		}
		$desc = apply_filters( 'cw_meta_description', wp_strip_all_tags( $desc ) );
		echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
		echo '<meta property="og:title" content="' . esc_attr( wp_get_document_title() ) . '">' . "\n";
		echo '<meta property="og:description" content="' . esc_attr( $desc ) . '">' . "\n";
		echo '<meta property="og:type" content="website">' . "\n";
		echo '<meta property="og:site_name" content="' . esc_attr( get_bloginfo( 'name' ) ) . '">' . "\n";
		$image = is_singular() && has_post_thumbnail() ? get_the_post_thumbnail_url( null, 'large' ) : apply_filters( 'cw_og_image', '' );
		if ( $image ) {
			echo '<meta property="og:image" content="' . esc_url( $image ) . '">' . "\n";
			echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
		}
		if ( defined( 'CW_THEME_COLOR' ) ) {
			echo '<meta name="theme-color" content="' . esc_attr( CW_THEME_COLOR ) . '">' . "\n";
		}

		$graph = apply_filters( 'cw_schema', array() );
		if ( $graph ) {
			echo '<script type="application/ld+json">' . wp_json_encode(
				array(
					'@context' => 'https://schema.org',
					'@graph'   => array_values( $graph ),
				),
				JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
			) . "</script>\n";
		}
	},
	2
);

/** The business as structured data, shared by every page. */
function cw_schema_business( $type ) {
	$b = array(
		'@type' => $type,
		'@id'   => home_url( '/#business' ),
		'name'  => cw_biz( 'name' ),
		'url'   => home_url( '/' ),
	);
	if ( cw_biz( 'phone' ) ) {
		$b['telephone'] = cw_biz( 'phone' );
	}
	if ( cw_biz( 'email' ) ) {
		$b['email'] = cw_biz( 'email' );
	}
	if ( cw_biz( 'address' ) || cw_biz( 'city' ) ) {
		$b['address'] = array(
			'@type'           => 'PostalAddress',
			'streetAddress'   => cw_biz( 'address' ),
			'addressLocality' => cw_biz( 'city' ),
			'addressCountry'  => cw_biz( 'country' ),
		);
	}
	$spec = array();
	$map  = array(
		'mon' => 'Monday',
		'tue' => 'Tuesday',
		'wed' => 'Wednesday',
		'thu' => 'Thursday',
		'fri' => 'Friday',
		'sat' => 'Saturday',
		'sun' => 'Sunday',
	);
	foreach ( $map as $d => $name ) {
		$h = cw_hours_for( $d );
		if ( $h ) {
			$spec[] = array(
				'@type'     => 'OpeningHoursSpecification',
				'dayOfWeek' => $name,
				'opens'     => $h['open'],
				'closes'    => $h['close'],
			);
		}
	}
	if ( $spec ) {
		$b['openingHoursSpecification'] = $spec;
	}
	$same = array_values( array_filter( array( cw_biz( 'instagram' ), cw_biz( 'facebook' ), cw_biz( 'tiktok' ) ) ) );
	if ( $same ) {
		$b['sameAs'] = $same;
	}
	$logo = apply_filters( 'cw_og_image', '' );
	if ( $logo ) {
		$b['image'] = $logo;
	}
	return $b;
}
