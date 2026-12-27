<?php
/**
 * Settings boxes on content types (price, size, dates, galleries...), built from a simple list
 * of fields. Values are saved as post meta and also exposed to the REST API.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$GLOBALS['cw_field_boxes'] = array();

/**
 * Add a settings box to a content type.
 *
 * @param string $post_type Content type.
 * @param string $title     Box title.
 * @param array  $fields    key => array( 'label', 'type', 'options', 'help', 'step', 'placeholder', 'post_type', 'width' ).
 */
function cw_field_box( $post_type, $title, $fields, $context = 'normal' ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- all four are stored by compact() below.
	$GLOBALS['cw_field_boxes'][] = compact( 'post_type', 'title', 'fields', 'context' );
}

add_action(
	'init',
	function () {
		foreach ( $GLOBALS['cw_field_boxes'] as $box ) {
			foreach ( $box['fields'] as $key => $f ) {
				$type = isset( $f['type'] ) ? $f['type'] : 'text';
				register_post_meta(
					$box['post_type'],
					'_cw_' . $key,
					array(
						'single'        => true,
						'type'          => in_array( $type, array( 'number' ), true ) ? 'number' : ( 'toggle' === $type ? 'boolean' : 'string' ),
						'show_in_rest'  => true,
						'auth_callback' => function () {
							return current_user_can( 'edit_posts' );
						},
					)
				);
			}
		}
	},
	20
);

add_action(
	'add_meta_boxes',
	function ( $post_type ) {
		foreach ( $GLOBALS['cw_field_boxes'] as $i => $box ) {
			if ( $box['post_type'] !== $post_type ) {
				continue;
			}
			add_meta_box( 'cw-box-' . $i, $box['title'], 'cw_render_field_box', $post_type, $box['context'], 'high', array( 'box' => $box ) );
		}
	}
);

function cw_render_field_box( $post, $args ) {
	$box = $args['args']['box'];
	wp_nonce_field( 'cw_fields', 'cw_fields_nonce' );
	echo '<div class="cw-fields">';
	foreach ( $box['fields'] as $key => $f ) {
		$type  = isset( $f['type'] ) ? $f['type'] : 'text';
		$value = get_post_meta( $post->ID, '_cw_' . $key, true );
		$name  = 'cw_field[' . $key . ']';
		$id    = 'cw-field-' . $key;
		$wide  = in_array( $type, array( 'textarea', 'lines', 'gallery', 'checkboxes' ), true ) || ! empty( $f['wide'] );
		echo '<div class="cw-field' . ( $wide ? ' cw-field--wide' : '' ) . '">';
		if ( 'toggle' !== $type ) {
			echo '<label for="' . esc_attr( $id ) . '">' . esc_html( $f['label'] ) . '</label>';
		}
		switch ( $type ) {
			case 'textarea':
			case 'lines':
				echo '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="' . ( 'lines' === $type ? 5 : 3 ) . '">' . esc_textarea( $value ) . '</textarea>';
				break;
			case 'select':
				echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
				foreach ( $f['options'] as $ov => $ol ) {
					echo '<option value="' . esc_attr( $ov ) . '" ' . selected( (string) $value, (string) $ov, false ) . '>' . esc_html( $ol ) . '</option>';
				}
				echo '</select>';
				break;
			case 'checkboxes':
				$set = array_filter( explode( ',', (string) $value ) );
				echo '<div class="cw-checks">';
				foreach ( $f['options'] as $ov => $ol ) {
					echo '<label><input type="checkbox" name="' . esc_attr( $name ) . '[]" value="' . esc_attr( $ov ) . '" ' . checked( in_array( (string) $ov, $set, true ), true, false ) . '> ' . esc_html( $ol ) . '</label>';
				}
				echo '</div>';
				break;
			case 'toggle':
				echo '<label><input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1" ' . checked( (bool) $value, true, false ) . '> ' . esc_html( $f['label'] ) . '</label>';
				break;
			case 'post':
				$posts = get_posts(
					array(
						'post_type'   => $f['post_type'],
						'numberposts' => 100,
						'orderby'     => 'title',
						'order'       => 'ASC',
					)
				);
				echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"><option value="">—</option>';
				foreach ( $posts as $p ) {
					echo '<option value="' . (int) $p->ID . '" ' . selected( (int) $value, $p->ID, false ) . '>' . esc_html( $p->post_title ) . '</option>';
				}
				echo '</select>';
				break;
			case 'gallery':
				$ids = array_filter( array_map( 'absint', explode( ',', (string) $value ) ) );
				echo '<div class="cw-gallery-field" data-cw-gallery>';
				echo '<input type="hidden" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( implode( ',', $ids ) ) . '">';
				echo '<div class="cw-gallery-field__thumbs">';
				foreach ( $ids as $aid ) {
					echo wp_get_attachment_image( $aid, 'thumbnail' );
				}
				echo '</div><button type="button" class="button" data-cw-gallery-pick>' . esc_html__( 'Choose images', 'default' ) . '</button> ';
				echo '<button type="button" class="button-link" data-cw-gallery-clear>' . esc_html__( 'Clear', 'default' ) . '</button></div>';
				break;
			default:
				$input_type = in_array( $type, array( 'number', 'date', 'url', 'email', 'time' ), true ) ? $type : 'text';
				echo '<input type="' . esc_attr( $input_type ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"';
				if ( isset( $f['step'] ) ) {
					echo ' step="' . esc_attr( $f['step'] ) . '"';
				}
				if ( isset( $f['placeholder'] ) ) {
					echo ' placeholder="' . esc_attr( $f['placeholder'] ) . '"';
				}
				echo '>';
		}
		if ( ! empty( $f['help'] ) ) {
			echo '<p class="description">' . esc_html( $f['help'] ) . '</p>';
		}
		echo '</div>';
	}
	echo '</div>';
}

add_action(
	'save_post',
	function ( $post_id, $post ) {
		if ( ! isset( $_POST['cw_fields_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['cw_fields_nonce'] ) ), 'cw_fields' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$in = isset( $_POST['cw_field'] ) ? wp_unslash( $_POST['cw_field'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		foreach ( $GLOBALS['cw_field_boxes'] as $box ) {
			if ( $box['post_type'] !== $post->post_type ) {
				continue;
			}
			foreach ( $box['fields'] as $key => $f ) {
				$type = isset( $f['type'] ) ? $f['type'] : 'text';
				$raw  = isset( $in[ $key ] ) ? $in[ $key ] : '';
				switch ( $type ) {
					case 'number':
						$val = '' === $raw ? '' : (float) $raw;
						break;
					case 'toggle':
						$val = $raw ? 1 : 0;
						break;
					case 'checkboxes':
						$val = implode( ',', array_map( 'sanitize_key', (array) $raw ) );
						break;
					case 'gallery':
						$val = implode( ',', array_filter( array_map( 'absint', explode( ',', (string) $raw ) ) ) );
						break;
					case 'textarea':
					case 'lines':
						$val = sanitize_textarea_field( $raw );
						break;
					case 'url':
						$val = esc_url_raw( $raw );
						break;
					case 'post':
						$val = absint( $raw );
						$val = $val ? $val : '';
						break;
					default:
						$val = sanitize_text_field( $raw );
				}
				update_post_meta( $post_id, '_cw_' . $key, $val );
			}
		}
	},
	10,
	2
);

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_script( 'cw-admin', CW_URI . '/assets/js/admin.js', array( 'jquery' ), CW_VER, true );
		wp_add_inline_style(
			'wp-admin',
			'
		.cw-fields{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:14px 18px;padding:6px 0}
		.cw-field label{display:block;font-weight:600;margin-bottom:4px}
		.cw-field input[type=text],.cw-field input[type=number],.cw-field input[type=url],.cw-field input[type=date],.cw-field input[type=time],.cw-field input[type=email],.cw-field select,.cw-field textarea{width:100%}
		.cw-field--wide{grid-column:1/-1}.cw-checks{display:flex;flex-wrap:wrap;gap:6px 16px}.cw-checks label{font-weight:400}
		.cw-gallery-field__thumbs{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:8px}.cw-gallery-field__thumbs img{width:64px;height:64px;object-fit:cover;border-radius:4px}
		.cw-inbox-table th{text-align:left;width:180px;padding:6px 10px 6px 0;vertical-align:top}.cw-inbox-table td{padding:6px 0}
	'
		);
	}
);
