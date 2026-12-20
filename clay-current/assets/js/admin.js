/* Image picker for gallery fields in the dashboard. */
( function ( $ ) {
	$( document ).on( 'click', '[data-cw-gallery-pick]', function ( e ) {
		e.preventDefault();
		var wrap = $( this ).closest( '[data-cw-gallery]' );
		var input = wrap.find( 'input[type=hidden]' );
		var frame = wp.media( { title: 'Choose images', multiple: 'add', library: { type: 'image' }, button: { text: 'Use these images' } } );
		frame.on( 'open', function () {
			var sel = frame.state().get( 'selection' );
			( input.val() || '' ).split( ',' ).filter( Boolean ).forEach( function ( id ) {
				var a = wp.media.attachment( id ); a.fetch(); sel.add( a );
			} );
		} );
		frame.on( 'select', function () {
			var items = frame.state().get( 'selection' ).toJSON();
			input.val( items.map( function ( i ) { return i.id; } ).join( ',' ) );
			var thumbs = wrap.find( '.cw-gallery-field__thumbs' ).empty();
			items.forEach( function ( i ) {
				var src = i.sizes && i.sizes.thumbnail ? i.sizes.thumbnail.url : i.url;
				thumbs.append( $( '<img>' ).attr( { src: src, alt: '' } ) );
			} );
		} );
		frame.open();
	} );
	$( document ).on( 'click', '[data-cw-gallery-clear]', function ( e ) {
		e.preventDefault();
		var wrap = $( this ).closest( '[data-cw-gallery]' );
		wrap.find( 'input[type=hidden]' ).val( '' );
		wrap.find( '.cw-gallery-field__thumbs' ).empty();
	} );
} )( jQuery );
