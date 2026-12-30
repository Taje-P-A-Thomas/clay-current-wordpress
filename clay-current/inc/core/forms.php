<?php
/**
 * Working forms, part two: the REST endpoint the forms post to, the handler that checks,
 * saves and emails each entry, the anti-spam fields, the field helper and the contact form.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* REST endpoint the forms post to. */
add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			CW_PFX . '/v1',
			'/form/(?P<form>[a-z_]+)',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => 'cw_handle_form',
			)
		);
	}
);

function cw_handle_form( WP_REST_Request $req ) {
	$key  = $req['form'];
	$form = cw_form( $key );
	if ( ! $form ) {
		return new WP_Error( 'cw_no_form', 'This form is not available.', array( 'status' => 404 ) );
	}
	$in = $req->get_json_params();
	if ( ! is_array( $in ) ) {
		$in = $req->get_body_params();
	}

	// Spam traps: a hidden field only bots fill in, and a minimum time on the page.
	if ( ! empty( $in['cw_hp'] ) ) {
		return array(
			'ok'      => true,
			'message' => is_string( $form['success'] ) ? $form['success'] : 'Thank you!',
		);
	}
	$ts = isset( $in['cw_ts'] ) ? (int) $in['cw_ts'] : 0;
	if ( $ts && ( time() - $ts ) < 2 ) {
		return new WP_Error( 'cw_too_fast', 'That was quick! Please check your details and send again.', array( 'status' => 400 ) );
	}
	$limit_key = CW_PFX . '_rl_' . cw_visitor_key();
	$hits      = (int) get_transient( $limit_key );
	if ( $hits >= 12 ) {
		return new WP_Error( 'cw_slow_down', 'Too many messages from this connection. Please try again in a few minutes.', array( 'status' => 429 ) );
	}

	// Clean and check each field.
	$data   = array();
	$errors = array();
	foreach ( $form['fields'] as $fk => $f ) {
		$type = isset( $f['type'] ) ? $f['type'] : 'text';
		$raw  = isset( $in[ $fk ] ) ? $in[ $fk ] : '';
		if ( 'computed' === $type ) {
			continue;
		}
		if ( is_array( $raw ) ) {
			$raw = 'items' === $type ? $raw : implode( ', ', array_map( 'sanitize_text_field', $raw ) );
		}
		switch ( $type ) {
			case 'email':
				$val = sanitize_email( $raw );
				if ( $raw && ! is_email( $val ) ) {
					$errors[ $fk ] = 'Please enter a valid email address.';
				}
				break;
			case 'textarea':
				$val = sanitize_textarea_field( $raw );
				break;
			case 'number':
				$val = '' === $raw ? '' : (float) $raw;
				break;
			case 'date':
				$val = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $raw ) ? $raw : '';
				if ( $raw && ! $val ) {
					$errors[ $fk ] = 'Please choose a date.';
				}
				break;
			case 'select':
				$val = sanitize_text_field( $raw );
				if ( $val && ! empty( $f['options'] ) && ! isset( $f['options'][ $val ] ) && ! in_array( $val, $f['options'], true ) ) {
					$errors[ $fk ] = 'Please choose one of the options.';
				}
				break;
			case 'items':
				$val = $raw; // Checked by the form's own validator.
				break;
			case 'checkbox':
				$val = $raw ? 'Yes' : '';
				break;
			default:
				$val = sanitize_text_field( $raw );
		}
		if ( ! empty( $f['required'] ) && ( '' === $val || array() === $val ) ) {
			$errors[ $fk ] = isset( $f['error'] ) ? $f['error'] : 'This is required.';
		}
		if ( is_string( $val ) && mb_strlen( $val ) > 5000 ) {
			$val = mb_substr( $val, 0, 5000 );
		}
		$data[ $fk ] = $val;
	}
	if ( $errors ) {
		return new WP_Error(
			'cw_invalid',
			'Please check the highlighted fields.',
			array(
				'status' => 400,
				'fields' => $errors,
			)
		);
	}

	// Form-specific checks (availability, prices, dates...).
	if ( is_callable( $form['validate'] ) ) {
		$data = call_user_func( $form['validate'], $data );
		if ( is_wp_error( $data ) ) {
			$err = $data->get_error_data();
			return new WP_Error(
				$data->get_error_code(),
				$data->get_error_message(),
				array(
					'status' => 400,
					'fields' => isset( $err['fields'] ) ? $err['fields'] : array(),
				)
			);
		}
	}

	$title = is_callable( $form['title'] ) ? call_user_func( $form['title'], $data ) : ( isset( $data['name'] ) ? $data['name'] : $form['singular'] );
	$meta  = array( '_cw_status' => 'new' );
	foreach ( $data as $fk => $val ) {
		if ( 'items' === ( isset( $form['fields'][ $fk ]['type'] ) ? $form['fields'][ $fk ]['type'] : '' ) ) {
			continue;
		}
		$meta[ '_cw_' . $fk ] = $val;
	}
	if ( ! empty( $data['_summary'] ) ) {
		$meta['_cw_summary'] = $data['_summary'];
	}
	$post_id = wp_insert_post(
		array(
			'post_type'   => $form['post_type'],
			'post_status' => 'publish',
			'post_title'  => wp_strip_all_tags( $title ),
			'meta_input'  => $meta,
		),
		true
	);
	if ( is_wp_error( $post_id ) ) {
		return new WP_Error( 'cw_save', 'Sorry, we couldn\'t save that. Please try again or call us.', array( 'status' => 500 ) );
	}
	set_transient( $limit_key, $hits + 1, 10 * MINUTE_IN_SECONDS );
	do_action( 'cw_form_saved', $key, $post_id, $data );

	// Email the business.
	$lines = array();
	foreach ( $form['fields'] as $fk => $f ) {
		if ( isset( $data[ $fk ] ) && '' !== $data[ $fk ] && ! is_array( $data[ $fk ] ) ) {
			$lines[] = $f['label'] . ': ' . $data[ $fk ];
		}
	}
	if ( ! empty( $data['_summary'] ) ) {
		$lines[] = '';
		$lines[] = $data['_summary'];
	}
	$lines[] = '';
	$lines[] = 'Open it in the dashboard: ' . admin_url( 'post.php?post=' . $post_id . '&action=edit' );
	$headers = array();
	if ( ! empty( $data['email'] ) ) {
		$headers[] = 'Reply-To: ' . ( isset( $data['name'] ) ? str_replace( array( "\r", "\n", ',' ), '', $data['name'] ) . ' ' : '' ) . '<' . $data['email'] . '>';
	}
	wp_mail( cw_notify_email(), '[' . cw_biz( 'name' ) . '] New ' . strtolower( $form['singular'] ) . ': ' . $title, implode( "\n", $lines ), $headers );

	// Confirmation to the visitor.
	if ( ! empty( $data['email'] ) && is_callable( $form['confirm'] ) ) {
		$body = call_user_func( $form['confirm'], $data, $post_id );
		if ( $body && ( ! isset( $form['lookup'] ) || $form['lookup'] ) ) {
			$body .= "\n\nYour reference: " . cw_entry_ref( $post_id ) . "\nCheck where it stands any time, with this reference and your email: " . cw_status_check_url();
		}
		if ( $body ) {
			wp_mail( $data['email'], cw_biz( 'name' ) . ': ' . sprintf( 'we received your %s', strtolower( $form['singular'] ) ), $body );
		}
	}

	$success = is_callable( $form['success'] ) ? call_user_func( $form['success'], $data, $post_id ) : $form['success'];
	$message = html_entity_decode( wp_strip_all_tags( (string) $success ), ENT_QUOTES, 'UTF-8' );
	$ref     = ( ! isset( $form['lookup'] ) || $form['lookup'] ) ? cw_entry_ref( $post_id ) : '';
	if ( $ref && false === strpos( $message, $ref ) ) {
		$message .= ' Your reference: ' . $ref . '.';
	}
	return array(
		'ok'      => true,
		'message' => $message,
		'id'      => $post_id,
		'ref'     => $ref,
	);
}

/** Hidden anti-spam fields every form includes. */
function cw_form_traps() {
	return '<div class="cw-hp" aria-hidden="true"><label>Leave this empty<input type="text" name="cw_hp" tabindex="-1" autocomplete="off"></label></div><input type="hidden" name="cw_ts" value="' . time() . '">';
}

/** A labelled form field. */
function cw_input( $name, $label, $args = array() ) {
	$a   = wp_parse_args(
		$args,
		array(
			'type'         => 'text',
			'required'     => false,
			'options'      => array(),
			'placeholder'  => '',
			'value'        => '',
			'attrs'        => '',
			'width'        => 'half',
			'autocomplete' => '',
		)
	);
	$id  = 'f-' . $name . '-' . wp_unique_id();
	$req = $a['required'] ? ' required' : '';
	$out = '<div class="cw-f cw-f--' . esc_attr( $a['width'] ) . '" data-field="' . esc_attr( $name ) . '"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . ( $a['required'] ? '' : ' <span class="cw-f__opt">(optional)</span>' ) . '</label>';
	$ac  = $a['autocomplete'] ? ' autocomplete="' . esc_attr( $a['autocomplete'] ) . '"' : '';
	if ( 'select' === $a['type'] ) {
		$out .= '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"' . $req . ' ' . $a['attrs'] . '>';
		foreach ( $a['options'] as $v => $l ) {
			$out .= '<option value="' . esc_attr( $v ) . '"' . selected( (string) $a['value'], (string) $v, false ) . '>' . esc_html( $l ) . '</option>';
		}
		$out .= '</select>';
	} elseif ( 'textarea' === $a['type'] ) {
		$out .= '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="4" placeholder="' . esc_attr( $a['placeholder'] ) . '"' . $req . ' ' . $a['attrs'] . '>' . esc_textarea( $a['value'] ) . '</textarea>';
	} else {
		$out .= '<input id="' . esc_attr( $id ) . '" type="' . esc_attr( $a['type'] ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $a['value'] ) . '" placeholder="' . esc_attr( $a['placeholder'] ) . '"' . $req . $ac . ' ' . $a['attrs'] . '>';
	}
	$out .= '<span class="cw-f__error" role="alert"></span></div>';
	return $out;
}

/* The general contact form every site has. */
cw_register_form(
	'message',
	array(
		'post_type' => CW_PFX . '_msg',
		'label'     => 'Messages',
		'singular'  => 'Message',
		'icon'      => 'dashicons-email-alt',
		'statuses'  => array(
			'new'     => 'New',
			'replied' => 'Replied',
			'closed'  => 'Closed',
		),
		'columns'   => array( 'email', 'phone' ),
		'fields'    => array(
			'name'    => array(
				'label'    => 'Name',
				'required' => true,
				'error'    => 'Please tell us your name.',
			),
			'email'   => array(
				'label'    => 'Email',
				'type'     => 'email',
				'required' => true,
				'error'    => 'We need an email to reply to.',
			),
			'phone'   => array( 'label' => 'Phone' ),
			'topic'   => array( 'label' => 'Topic' ),
			'message' => array(
				'label'    => 'Message',
				'type'     => 'textarea',
				'required' => true,
				'error'    => 'Please write a short message.',
			),
		),
		'title'     => function ( $d ) {
			return $d['name'] . ( $d['topic'] ? ' · ' . $d['topic'] : '' );
		},
		'confirm'   => function ( $d ) {
			return "Hi {$d['name']},\n\nThanks for getting in touch with " . cw_biz( 'name' ) . ". We've received your message and will reply soon.\n\nYour message:\n{$d['message']}\n\n" . cw_biz( 'name' ) . ( cw_biz( 'phone' ) ? "\n" . cw_biz( 'phone' ) : '' );
		},
		'success'   => 'Thanks for your message! We\'ll get back to you soon, usually within one working day.',
	)
);

cw_block(
	'contact-form',
	array(
		'title'       => 'Contact form',
		'description' => 'A working contact form. Messages are saved under Messages and emailed to you.',
		'icon'        => 'mail',
		'controls'    => array(
			'topics' => array(
				'type'    => 'text',
				'label'   => 'Topics (comma separated, optional)',
				'default' => '',
			),
			'button' => array(
				'type'    => 'text',
				'label'   => 'Button text',
				'default' => 'Send message',
			),
		),
		'render'      => function ( $a ) {
			$html  = '<form class="cw-form cw-contact-form" data-cw-form="message" novalidate>';
			$html .= cw_input(
				'name',
				'Your name',
				array(
					'required'     => true,
					'autocomplete' => 'name',
				)
			);
			$html .= cw_input(
				'email',
				'Email',
				array(
					'type'         => 'email',
					'required'     => true,
					'autocomplete' => 'email',
				)
			);
			$html .= cw_input(
				'phone',
				'Phone',
				array(
					'type'         => 'tel',
					'autocomplete' => 'tel',
				)
			);
			$topics = array_filter( array_map( 'trim', explode( ',', (string) $a['topics'] ) ) );
			if ( $topics ) {
				$html .= cw_input(
					'topic',
					'What is it about?',
					array(
						'type'     => 'select',
						'required' => false,
						'options'  => array_combine( $topics, $topics ),
					)
				);
			}
			$html .= cw_input(
				'message',
				'Message',
				array(
					'type'     => 'textarea',
					'required' => true,
					'width'    => 'full',
				)
			);
			$html .= cw_form_traps();
			$html .= '<div class="cw-form__foot"><button class="cw-btn" type="submit">' . esc_html( $a['button'] ? $a['button'] : 'Send message' ) . '</button><p class="cw-form__fine">We only use your details to reply.</p></div>';
			$html .= '<p class="cw-form__status" aria-live="polite"></p></form>';
			return '<div class="cw-form-wrap">' . $html . '</div>' . cw_status_check_panel();
		},
	)
);
