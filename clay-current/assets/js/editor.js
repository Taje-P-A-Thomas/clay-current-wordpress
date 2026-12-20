/* Editor side of the theme blocks: a live preview plus sidebar controls. No build step needed. */
( function ( wp, cfg ) {
	if ( ! cfg ) { return; }
	var el = wp.element.createElement;
	var SSR = wp.serverSideRender;
	var Inspector = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var C = wp.components;

	var icon = function ( d ) {
		return el( 'svg', { width: 24, height: 24, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', strokeWidth: 1.7, strokeLinecap: 'round', strokeLinejoin: 'round' }, el( 'path', { d: d } ) );
	};

	if ( wp.blocks.getCategories && ! wp.blocks.getCategories().some( function ( c ) { return c.slug === cfg.category; } ) ) {
		wp.blocks.setCategories( [ { slug: cfg.category, title: cfg.title } ].concat( wp.blocks.getCategories() ) );
	}

	cfg.blocks.forEach( function ( b ) {
		var supports = { html: false };
		if ( b.align && b.align.length ) { supports.align = b.align; }
		wp.blocks.registerBlockType( b.name, {
			apiVersion: 2,
			title: b.title,
			description: b.description,
			category: cfg.category,
			icon: icon( b.icon ),
			attributes: b.attributes,
			supports: supports,
			usesContext: b.context ? [ 'postId', 'postType' ] : [],
			edit: function ( props ) {
				var a = props.attributes, set = props.setAttributes;
				var fields = Object.keys( b.controls || {} ).map( function ( key ) {
					var c = b.controls[ key ];
					var common = { key: key, label: c.label, help: c.help, __nextHasNoMarginBottom: true };
					var change = function ( v ) { var o = {}; o[ key ] = v; set( o ); };
					if ( c.type === 'select' ) {
						return el( C.SelectControl, Object.assign( common, { value: a[ key ], options: Object.keys( c.options ).map( function ( k ) { return { value: k, label: c.options[ k ] }; } ), onChange: change } ) );
					}
					if ( c.type === 'toggle' ) {
						return el( C.ToggleControl, Object.assign( common, { checked: !! a[ key ], onChange: change } ) );
					}
					if ( c.type === 'range' || c.type === 'number' ) {
						return el( C.RangeControl, Object.assign( common, { value: a[ key ], min: c.min || 0, max: c.max || 24, onChange: change } ) );
					}
					return el( C.TextControl, Object.assign( common, { value: a[ key ], onChange: change } ) );
				} );
				var query = props.context && props.context.postId ? { post_id: props.context.postId } : {};
				return el( 'div', useBlockProps(),
					fields.length ? el( Inspector, {}, el( C.PanelBody, { title: b.title }, fields ) ) : null,
					el( C.Disabled, {}, el( SSR, { block: b.name, attributes: a, urlQueryArgs: query } ) )
				);
			},
			save: function () { return null; }
		} );
	} );
} )( window.wp, window.cwBlocks );
