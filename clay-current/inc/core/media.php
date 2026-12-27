<?php
/**
 * Images that ship with the theme are copied into the Media Library on setup,
 * so every picture can be swapped there like any photo you upload.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Attachment ID for a theme image key (0 if it isn't in the Media Library). */
function cw_img_id( $key ) {
	$map = get_option( CW_PFX . '_images', array() );
	$id  = isset( $map[ $key ] ) ? (int) $map[ $key ] : 0;
	return ( $id && get_post( $id ) ) ? $id : 0;
}

/** Address of a theme image: the Media Library copy when there is one, else the file in the theme. */
function cw_img( $key, $size = 'full' ) {
	$id = cw_img_id( $key );
	if ( $id ) {
		$src = wp_get_attachment_image_url( $id, $size );
		if ( $src ) {
			return $src;
		}
	}
	return CW_URI . '/assets/images/' . $key . '.jpg';
}

/** An Image block (valid editor markup). */
function cw_image_block( $key, $alt, $args = array() ) {
	$a     = wp_parse_args(
		$args,
		array(
			'class'  => '',
			'size'   => 'large',
			'radius' => '',
			'align'  => '',
		)
	);
	$id    = cw_img_id( $key );
	$attrs = array();
	if ( $id ) {
		$attrs['id'] = $id;
	}
	if ( $a['align'] ) {
		$attrs['align'] = $a['align'];
	}
	$attrs['sizeSlug']        = $a['size'];
	$attrs['linkDestination'] = 'none';
	if ( $a['class'] ) {
		$attrs['className'] = $a['class'];
	}
	$fig_class = trim( 'wp-block-image ' . ( $a['align'] ? 'align' . $a['align'] . ' ' : '' ) . 'size-' . $a['size'] . ' ' . $a['class'] );
	$img_class = $id ? ' class="wp-image-' . $id . '"' : '';
	return '<!-- wp:image ' . wp_json_encode( $attrs, JSON_UNESCAPED_SLASHES ) . " -->\n" .
	'<figure class="' . esc_attr( $fig_class ) . '"><img src="' . esc_url( cw_img( $key, $a['size'] ) ) . '" alt="' . esc_attr( $alt ) . '"' . $img_class . '/></figure>' .
	"\n<!-- /wp:image -->";
}

/** Copy every theme image listed by the site into the Media Library (once each). */
function cw_import_images( $images ) {
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	$map = get_option( CW_PFX . '_images', array() );
	foreach ( $images as $key => $alt ) {
		if ( ! empty( $map[ $key ] ) && get_post( $map[ $key ] ) ) {
			continue;
		}
		$file = CW_DIR . '/assets/images/' . $key . '.jpg';
		if ( ! file_exists( $file ) ) {
			continue;
		}
		$upload = wp_upload_bits( CW_PFX . '-' . $key . '.jpg', null, file_get_contents( $file ) ); // phpcs:ignore
		if ( ! empty( $upload['error'] ) ) {
			continue;
		}
		$id = wp_insert_attachment(
			array(
				'post_mime_type' => 'image/jpeg',
				'post_title'     => $alt,
				'post_status'    => 'inherit',
			),
			$upload['file']
		);
		if ( ! $id || is_wp_error( $id ) ) {
			continue;
		}
		wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $upload['file'] ) );
		update_post_meta( $id, '_wp_attachment_image_alt', $alt );
		$map[ $key ] = $id;
		update_option( CW_PFX . '_images', $map, false );
	}
	return $map;
}

/** Gallery of images for a post (from a gallery field), falling back to the featured image. */
function cw_gallery_ids( $post_id, $field = 'gallery' ) {
	$ids   = array_filter( array_map( 'absint', explode( ',', (string) cw_meta( $post_id, $field ) ) ) );
	$thumb = get_post_thumbnail_id( $post_id );
	if ( $thumb && ! in_array( $thumb, $ids, true ) ) {
		array_unshift( $ids, $thumb );
	}
	return array_values( $ids );
}

/** A post's main picture, or a theme image as a stand-in. */
function cw_post_image( $post_id, $size = 'large', $attrs = array() ) {
	if ( has_post_thumbnail( $post_id ) ) {
		return get_the_post_thumbnail( $post_id, $size, array_merge( array( 'loading' => 'lazy' ), $attrs ) );
	}
	return '<span class="cw-noimg"></span>';
}
