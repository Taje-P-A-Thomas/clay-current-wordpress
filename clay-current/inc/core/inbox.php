<?php
/**
 * Working forms. Each form (bookings, orders, enquiries...) saves what visitors send into its own
 * list in the dashboard, emails the business and sends the visitor a confirmation.
 * Forms post to the REST API, with a hidden trap field and a time check to stop spam bots.
 *
 * The REST endpoint the forms post to, the form handler and the field helpers are in
 * inc/core/forms.php.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$GLOBALS['cw_forms'] = array();

/**
 * Register a form and the dashboard list its entries go into.
 *
 * Keys: post_type, label, singular, icon, fields (key => label, type, required, options),
 * statuses (key => label), tones (status key => success, pending or neutral; optional),
 * lookup (false to leave it out of the visitor status check), columns (field keys),
 * validate (callable returning array|WP_Error), title (callable), confirm (callable returning
 * email text or ''), success (callable or string).
 */
function cw_register_form( $key, $args ) {
	$GLOBALS['cw_forms'][ $key ] = wp_parse_args(
		$args,
		array(
			'statuses' => array(
				'new'  => 'New',
				'done' => 'Done',
			),
			'columns'  => array(),
			'icon'     => 'dashicons-email',
			'validate' => null,
			'title'    => null,
			'confirm'  => null,
			'success'  => 'Thank you! We\'ll be in touch soon.',
		)
	);
}

function cw_form( $key ) {
	return isset( $GLOBALS['cw_forms'][ $key ] ) ? $GLOBALS['cw_forms'][ $key ] : null;
}

/** Read a saved entry's field. */
function cw_entry( $post_id, $field ) {
	return get_post_meta( $post_id, '_cw_' . $field, true );
}

add_action(
	'init',
	function () {
		foreach ( $GLOBALS['cw_forms'] as $key => $form ) {
			register_post_type(
				$form['post_type'],
				array(
					'labels'       => array(
						'name'          => $form['label'],
						'singular_name' => $form['singular'],
						'edit_item'     => sprintf( 'View %s', strtolower( $form['singular'] ) ),
						'search_items'  => sprintf( 'Search %s', strtolower( $form['label'] ) ),
						'not_found'     => sprintf( 'No %s yet.', strtolower( $form['label'] ) ),
					),
					'public'       => false,
					'show_ui'      => true,
					'show_in_menu' => true,
					'menu_icon'    => $form['icon'],
					'supports'     => array( 'title' ),
					'capabilities' => array( 'create_posts' => 'do_not_allow' ),
					'map_meta_cap' => true,
				)
			);
		}
	}
);

/* The entry screen: every field in a table, plus a status you can change. */
add_action(
	'add_meta_boxes',
	function ( $post_type ) {
		foreach ( $GLOBALS['cw_forms'] as $key => $form ) {
			if ( $form['post_type'] !== $post_type ) {
				continue;
			}
			add_meta_box(
				'cw-entry',
				$form['singular'] . ' details',
				function ( $post ) use ( $form ) {
					echo '<table class="cw-inbox-table">';
					foreach ( $form['fields'] as $fk => $f ) {
						$val = cw_entry( $post->ID, $fk );
						if ( '' === $val || null === $val ) {
							continue;
						}
						if ( 'email' === ( isset( $f['type'] ) ? $f['type'] : '' ) ) {
							$val = '<a href="mailto:' . esc_attr( $val ) . '">' . esc_html( $val ) . '</a>';
						} else {
							$val = nl2br( esc_html( is_array( $val ) ? implode( ', ', $val ) : $val ) );
						}
                        echo '<tr><th>' . esc_html( $f['label'] ) . '</th><td>' . $val . '</td></tr>'; // phpcs:ignore
					}
					$extra = get_post_meta( $post->ID, '_cw_summary', true );
					if ( $extra ) {
						echo '<tr><th>Summary</th><td>' . nl2br( esc_html( $extra ) ) . '</td></tr>';
					}
					echo '<tr><th>Received</th><td>' . esc_html( get_the_date( 'D j M Y, g:i A', $post ) ) . '</td></tr>';
					echo '</table>';
				},
				$post_type,
				'normal',
				'high'
			);
			add_meta_box(
				'cw-status',
				'Status',
				function ( $post ) use ( $form ) {
					wp_nonce_field( 'cw_status', 'cw_status_nonce' );
					$cur = get_post_meta( $post->ID, '_cw_status', true );
					$cur = $cur ? $cur : 'new';
					echo '<select name="cw_status" style="width:100%">';
					foreach ( $form['statuses'] as $sk => $sl ) {
						echo '<option value="' . esc_attr( $sk ) . '" ' . selected( $cur, $sk, false ) . '>' . esc_html( $sl ) . '</option>';
					}
					echo '</select><p class="description">Click Update to save.</p>';
					$email = cw_entry( $post->ID, 'email' );
					if ( $email ) {
						echo '<p><a class="button" href="mailto:' . esc_attr( $email ) . '?subject=' . rawurlencode( get_the_title( $post ) ) . '">Reply by email</a></p>';
					}
				},
				$post_type,
				'side',
				'high'
			);
			remove_meta_box( 'slugdiv', $post_type, 'normal' );
		}
	}
);

add_action(
	'save_post',
	function ( $post_id ) {
		if ( ! isset( $_POST['cw_status_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['cw_status_nonce'] ) ), 'cw_status' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) || ! isset( $_POST['cw_status'] ) ) {
			return;
		}
		update_post_meta( $post_id, '_cw_status', sanitize_key( wp_unslash( $_POST['cw_status'] ) ) );
	}
);

/* List columns. */
add_action(
	'admin_init',
	function () {
		foreach ( $GLOBALS['cw_forms'] as $key => $form ) {
			$pt = $form['post_type'];
			add_filter(
				"manage_{$pt}_posts_columns",
				function ( $cols ) use ( $form ) {
					$new = array(
						'cb'    => $cols['cb'],
						'title' => $form['singular'],
					);
					foreach ( $form['columns'] as $c ) {
						$new[ 'cw_' . $c ] = $form['fields'][ $c ]['label'];
					}
					$new['cw_status'] = 'Status';
					$new['date']      = 'Received';
					return $new;
				}
			);
			add_action(
				"manage_{$pt}_posts_custom_column",
				function ( $col, $post_id ) use ( $form ) {
					if ( 'cw_status' === $col ) {
						$s     = get_post_meta( $post_id, '_cw_status', true );
						$s     = $s ? $s : 'new';
						$label = isset( $form['statuses'][ $s ] ) ? $form['statuses'][ $s ] : $s;
						echo '<span class="cw-status cw-status--' . esc_attr( $s ) . '" style="' . esc_attr( cw_status_pill_style( cw_status_tone( $s, $form ) ) ) . '">' . esc_html( $label ) . '</span>';
					} elseif ( 0 === strpos( $col, 'cw_' ) ) {
						echo esc_html( cw_entry( $post_id, substr( $col, 3 ) ) );
					}
				},
				10,
				2
			);
			add_filter(
				'post_row_actions',
				function ( $actions, $post ) use ( $pt ) {
					if ( $post->post_type === $pt ) {
						unset( $actions['inline hide-if-no-js'] );
						$email = cw_entry( $post->ID, 'email' );
						if ( $email ) {
							$actions['cw_reply'] = '<a href="mailto:' . esc_attr( $email ) . '?subject=' . rawurlencode( get_the_title( $post ) ) . '">Reply by email</a>';
						}
					}
					return $actions;
				},
				10,
				2
			);
		}
	}
);

/* New entries count bubble in the menu. */
add_action(
	'admin_menu',
	function () {
		global $menu;
		foreach ( $GLOBALS['cw_forms'] as $form ) {
			$count = count(
				get_posts(
					array(
						'post_type'   => $form['post_type'],
						'numberposts' => 99,
						'fields'      => 'ids',
						'meta_key'    => '_cw_status',
						'meta_value'  => 'new',
						'post_status' => 'publish',
					)
				)
			);
			if ( ! $count ) {
				continue;
			}
			foreach ( $menu as $i => $item ) {
				if ( isset( $item[2] ) && 'edit.php?post_type=' . $form['post_type'] === $item[2] ) {
					// The count badge is added to the admin menu the same way WordPress adds its own.
					$menu[ $i ][0] .= ' <span class="awaiting-mod"><span class="pending-count">' . (int) $count . '</span></span>'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
				}
			}
		}
	},
	99
);

require CW_DIR . '/inc/core/forms.php';
require CW_DIR . '/inc/core/status-check.php';
require CW_DIR . '/inc/core/dashboard.php';
