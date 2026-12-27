<?php
/**
 * Theme blocks. Each is drawn on the server so it always shows the latest content and settings,
 * and the editor shows a live preview with simple controls in the sidebar. No build step needed.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$GLOBALS['cw_blocks'] = array();

/**
 * Register a theme block.
 *
 * $args: title, description, icon (an icon name from cw_icon_paths), render (callable($attrs, $content, $block)),
 * controls (key => array( type: select|number|toggle|text|range, label, default, options, min, max, help )),
 * context (bool: needs the current post), align (array).
 */
function cw_block( $name, $args ) {
	$GLOBALS['cw_blocks'][ $name ] = $args;
}

add_action(
	'init',
	function () {
		wp_register_script( 'cw-editor', CW_URI . '/assets/js/editor.js', array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ), CW_VER, true );
		$config = array();
		foreach ( $GLOBALS['cw_blocks'] as $name => $b ) {
			$attributes = array(
				'className' => array(
					'type'    => 'string',
					'default' => '',
				),
			);
			$controls   = isset( $b['controls'] ) ? $b['controls'] : array();
			foreach ( $controls as $key => $c ) {
				$type               = in_array( $c['type'], array( 'number', 'range' ), true ) ? 'number' : ( 'toggle' === $c['type'] ? 'boolean' : 'string' );
				$attributes[ $key ] = array(
					'type'    => $type,
					'default' => isset( $c['default'] ) ? $c['default'] : ( 'number' === $type ? 0 : ( 'boolean' === $type ? false : '' ) ),
				);
			}
			$align = isset( $b['align'] ) ? $b['align'] : array();
			if ( $align ) {
				$attributes['align'] = array(
					'type'    => 'string',
					'default' => isset( $b['default_align'] ) ? $b['default_align'] : '',
				);
			}
			$full = CW_PFX . '/' . $name;
			register_block_type(
				$full,
				array(
					'api_version'     => 2,
					'editor_script'   => 'cw-editor',
					'attributes'      => $attributes,
					'uses_context'    => ! empty( $b['context'] ) ? array( 'postId', 'postType' ) : array(),
					'supports'        => array(
						'align' => $align ? $align : false,
						'html'  => false,
					),
					'render_callback' => function ( $attrs, $content, $block ) use ( $b ) {
						$html = call_user_func( $b['render'], $attrs, $content, $block );
						if ( ! empty( $attrs['align'] ) && $html ) {
							$html = preg_replace( '/class="/', 'class="align' . esc_attr( $attrs['align'] ) . ' ', $html, 1 );
						}
						return $html;
					},
				)
			);
			$config[] = array(
				'name'        => $full,
				'title'       => $b['title'],
				'description' => isset( $b['description'] ) ? $b['description'] : '',
				'icon'        => isset( cw_icon_paths()[ isset( $b['icon'] ) ? $b['icon'] : 'grid' ] ) ? cw_icon_paths()[ isset( $b['icon'] ) ? $b['icon'] : 'grid' ] : '',
				'attributes'  => $attributes,
				'controls'    => $controls,
				'align'       => $align,
				'context'     => ! empty( $b['context'] ),
			);
		}
		wp_add_inline_script(
			'cw-editor',
			'window.cwBlocks = ' . wp_json_encode(
				array(
					'category' => CW_PFX,
					'title'    => CW_NAME,
					'blocks'   => $config,
				)
			) . ';',
			'before'
		);
	},
	20
);

add_filter(
	'block_categories_all',
	function ( $cats ) {
		array_unshift(
			$cats,
			array(
				'slug'  => CW_PFX,
				'title' => CW_NAME,
				'icon'  => null,
			)
		);
		return $cats;
	}
);

/* The "Business info" block is shared by every site. */
cw_block(
	'business-info',
	array(
		'title'       => 'Business info',
		'description' => 'Phone, email, address, opening hours or social links from Business details.',
		'icon'        => 'pin',
		'controls'    => array(
			'show' => array(
				'type'    => 'select',
				'label'   => 'Show',
				'default' => 'contact',
				'options' => array(
					'contact'  => 'Phone, email and address',
					'hours'    => 'Opening hours',
					'open-now' => 'Open now / closed',
					'address'  => 'Address only',
					'socials'  => 'Social links',
					'whatsapp' => 'WhatsApp button',
				),
			),
		),
		'render'      => 'cw_render_business_info',
	)
);

/* Current year, so the footer copyright line never goes out of date. */
cw_block(
	'year',
	array(
		'title'  => 'Current year',
		'icon'   => 'calendar',
		'render' => function () {
			return '<span class="cw-year">' . esc_html( wp_date( 'Y' ) ) . '</span>';
		},
	)
);
