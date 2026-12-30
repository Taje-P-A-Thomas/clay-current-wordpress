/* Shared site behaviour: header on scroll, reveal-on-scroll, working forms, tabs and a photo lightbox. */
( function () {
	'use strict';
	var d = document;
	var data = window.cwData || {};

	/* Header gets a solid background once you scroll. */
	var onScroll = function () { d.body.classList.toggle( 'is-scrolled', window.scrollY > 12 ); };
	window.addEventListener( 'scroll', onScroll, { passive: true } );
	onScroll();

	/* Sections fade in as they come into view (skipped for people who prefer less motion). */
	var reduce = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	var revealables = d.querySelectorAll( '.reveal' );
	if ( 'IntersectionObserver' in window && ! reduce ) {
		var io = new IntersectionObserver( function ( entries ) {
			entries.forEach( function ( e ) {
				if ( e.isIntersecting ) { e.target.classList.add( 'is-in' ); io.unobserve( e.target ); }
			} );
		}, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 } );
		revealables.forEach( function ( el ) { io.observe( el ); } );
	} else {
		revealables.forEach( function ( el ) { el.classList.add( 'is-in' ); } );
	}

	/* Forms: send to the site, show errors next to each field, then a thank-you message. */
	var collect = function ( form ) {
		var out = {};
		new FormData( form ).forEach( function ( v, k ) {
			var key = k.replace( /\[\]$/, '' );
			if ( k.slice( -2 ) === '[]' ) { ( out[ key ] = out[ key ] || [] ).push( v ); } else { out[ key ] = v; }
		} );
		return out;
	};
	var clearErrors = function ( form ) {
		form.querySelectorAll( '.cw-f.has-error' ).forEach( function ( f ) { f.classList.remove( 'has-error' ); } );
		form.querySelectorAll( '.cw-f__error' ).forEach( function ( e ) { e.textContent = ''; } );
	};
	d.addEventListener( 'submit', function ( e ) {
		var form = e.target.closest( 'form[data-cw-form]' );
		if ( ! form ) { return; }
		e.preventDefault();
		if ( form.classList.contains( 'is-sending' ) ) { return; }
		clearErrors( form );
		var status = form.querySelector( '.cw-form__status' );
		var payload = collect( form );
		var before = new CustomEvent( 'cw:before', { detail: payload, cancelable: true } );
		if ( ! form.dispatchEvent( before ) ) { return; }
		form.classList.add( 'is-sending' );
		if ( status ) { status.textContent = 'Sending…'; status.className = 'cw-form__status'; }
		var headers = { 'Content-Type': 'application/json' };
		if ( data.nonce ) { headers[ 'X-WP-Nonce' ] = data.nonce; }
		fetch( data.rest + 'form/' + form.getAttribute( 'data-cw-form' ), { method: 'POST', headers: headers, body: JSON.stringify( payload ), credentials: 'same-origin' } )
			.then( function ( r ) { return r.json().then( function ( j ) { return { ok: r.ok, body: j }; } ); } )
			.then( function ( res ) {
				form.classList.remove( 'is-sending' );
				if ( res.ok && res.body && res.body.ok ) {
					var done = d.createElement( 'div' );
					done.className = 'cw-form__done';
					done.setAttribute( 'role', 'status' );
					done.setAttribute( 'tabindex', '-1' );
					done.innerHTML = '<span class="cw-form__tick" aria-hidden="true"><svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg></span><p></p>';
					done.querySelector( 'p' ).textContent = res.body.message;
					form.replaceWith( done );
					done.focus();
					d.dispatchEvent( new CustomEvent( 'cw:sent', { detail: { form: form.getAttribute( 'data-cw-form' ), result: res.body, payload: payload } } ) );
					return;
				}
				var body = res.body || {};
				var fields = body.data && body.data.fields ? body.data.fields : {};
				var first = null;
				Object.keys( fields ).forEach( function ( k ) {
					var f = form.querySelector( '[data-field="' + k + '"]' );
					if ( f ) {
						f.classList.add( 'has-error' );
						var er = f.querySelector( '.cw-f__error' );
						if ( er ) { er.textContent = fields[ k ]; }
						first = first || f.querySelector( 'input,select,textarea' );
					}
				} );
				if ( status ) { status.textContent = body.message || 'Something went wrong. Please try again.'; status.className = 'cw-form__status is-error'; }
				if ( first ) { first.focus(); }
			} )
			.catch( function () {
				form.classList.remove( 'is-sending' );
				if ( status ) { status.textContent = 'We couldn’t reach the site. Check your connection and try again.'; status.className = 'cw-form__status is-error'; }
			} );
	} );

	/* Tabs: buttons with data-tab show the matching data-panel. */
	d.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest( '[data-tab]' );
		if ( ! btn ) { return; }
		var wrap = btn.closest( '[data-cw-tabs]' );
		if ( ! wrap ) { return; }
		var name = btn.getAttribute( 'data-tab' );
		wrap.querySelectorAll( '[data-tab]' ).forEach( function ( b ) {
			var on = b === btn;
			b.classList.toggle( 'is-active', on );
			b.setAttribute( 'aria-selected', on ? 'true' : 'false' );
			b.setAttribute( 'tabindex', on ? '0' : '-1' );
		} );
		wrap.querySelectorAll( '[data-panel]' ).forEach( function ( p ) {
			var show = name === 'all' || p.getAttribute( 'data-panel' ) === name || ( ' ' + p.getAttribute( 'data-panel' ) + ' ' ).indexOf( ' ' + name + ' ' ) > -1;
			p.hidden = ! show;
		} );
	} );
	d.addEventListener( 'keydown', function ( e ) {
		var btn = e.target.closest && e.target.closest( '[role=tab][data-tab]' );
		if ( ! btn || ( e.key !== 'ArrowRight' && e.key !== 'ArrowLeft' ) ) { return; }
		var tabs = Array.prototype.slice.call( btn.parentNode.querySelectorAll( '[role=tab]' ) );
		var i = tabs.indexOf( btn ) + ( e.key === 'ArrowRight' ? 1 : -1 );
		var next = tabs[ ( i + tabs.length ) % tabs.length ];
		next.focus(); next.click();
	} );

	/* Lightbox: click a photo inside .is-lightbox (or [data-cw-lightbox]) to view it large. */
	var box, boxImg, boxCap, items = [], index = 0, lastFocus;
	var buildBox = function () {
		box = d.createElement( 'div' );
		box.className = 'cw-lightbox';
		box.setAttribute( 'role', 'dialog' );
		box.setAttribute( 'aria-modal', 'true' );
		box.setAttribute( 'aria-label', 'Photo viewer' );
		box.innerHTML = '<button class="cw-lightbox__close" aria-label="Close">×</button><button class="cw-lightbox__nav cw-lightbox__prev" aria-label="Previous photo">‹</button><figure><img alt=""><figcaption></figcaption></figure><button class="cw-lightbox__nav cw-lightbox__next" aria-label="Next photo">›</button>';
		d.body.appendChild( box );
		boxImg = box.querySelector( 'img' );
		boxCap = box.querySelector( 'figcaption' );
		box.addEventListener( 'click', function ( e ) {
			if ( e.target === box || e.target.closest( '.cw-lightbox__close' ) ) { closeBox(); }
			if ( e.target.closest( '.cw-lightbox__prev' ) ) { show( index - 1 ); }
			if ( e.target.closest( '.cw-lightbox__next' ) ) { show( index + 1 ); }
		} );
	};
	var show = function ( i ) {
		index = ( i + items.length ) % items.length;
		var img = items[ index ];
		boxImg.src = img.getAttribute( 'data-full' ) || img.currentSrc || img.src;
		boxImg.alt = img.alt || '';
		boxCap.textContent = img.alt || '';
		box.classList.toggle( 'is-single', items.length < 2 );
	};
	var closeBox = function () {
		box.classList.remove( 'is-open' );
		d.documentElement.classList.remove( 'cw-noscroll' );
		if ( lastFocus ) { lastFocus.focus(); }
	};
	d.addEventListener( 'click', function ( e ) {
		var img = e.target.closest( '.is-lightbox img, [data-cw-lightbox] img' );
		if ( ! img ) { return; }
		e.preventDefault();
		var group = img.closest( '.is-lightbox, [data-cw-lightbox]' );
		items = Array.prototype.slice.call( group.querySelectorAll( 'img' ) );
		if ( ! box ) { buildBox(); }
		lastFocus = d.activeElement;
		show( items.indexOf( img ) );
		box.classList.add( 'is-open' );
		d.documentElement.classList.add( 'cw-noscroll' );
		box.querySelector( '.cw-lightbox__close' ).focus();
	} );
	d.addEventListener( 'keydown', function ( e ) {
		if ( ! box || ! box.classList.contains( 'is-open' ) ) { return; }
		if ( e.key === 'Escape' ) { closeBox(); }
		if ( e.key === 'ArrowRight' ) { show( index + 1 ); }
		if ( e.key === 'ArrowLeft' ) { show( index - 1 ); }
	} );

	/* Status check: a reference and an email show where a booking, order or message stands. */
	var check = d.getElementById( 'status-check' );
	if ( check && window.location.hash === '#status-check' ) { check.open = true; }
	d.addEventListener( 'submit', function ( e ) {
		var form = e.target.closest( 'form[data-cw-check]' );
		if ( ! form ) { return; }
		e.preventDefault();
		if ( form.classList.contains( 'is-sending' ) ) { return; }
		clearErrors( form );
		var out = form.querySelector( '.cw-check__result' );
		var payload = collect( form );
		var missing = false;
		[ 'ref', 'email' ].forEach( function ( k ) {
			if ( ! String( payload[ k ] || '' ).trim() ) {
				var f = form.querySelector( '[data-field="' + k + '"]' );
				if ( f ) { f.classList.add( 'has-error' ); f.querySelector( '.cw-f__error' ).textContent = 'This is required.'; }
				missing = true;
			}
		} );
		if ( missing ) { return; }
		form.classList.add( 'is-sending' );
		out.className = 'cw-check__result';
		out.textContent = 'Checking…';
		fetch( data.rest + 'check', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify( { ref: payload.ref, email: payload.email } ), credentials: 'same-origin' } )
			.then( function ( r ) { return r.json().then( function ( j ) { return { ok: r.ok, body: j }; } ); } )
			.then( function ( res ) {
				form.classList.remove( 'is-sending' );
				var b = res.body || {};
				out.textContent = '';
				if ( ! res.ok || ! b.ok ) {
					out.className = 'cw-check__result is-error';
					out.textContent = b.message || 'Something went wrong. Please try again.';
					return;
				}
				out.className = 'cw-check__result is-' + ( b.tone || 'neutral' );
				var head = d.createElement( 'p' );
				head.className = 'cw-check__status';
				head.textContent = b.kind + ' ' + b.ref + ': ' + b.status;
				out.appendChild( head );
				var info = d.createElement( 'p' );
				info.className = 'cw-check__info';
				info.textContent = ( b.when ? 'For ' + b.when + '. ' : '' ) + 'Received ' + b.received + '.';
				out.appendChild( info );
			} )
			.catch( function () {
				form.classList.remove( 'is-sending' );
				out.className = 'cw-check__result is-error';
				out.textContent = 'We couldn’t reach the site. Check your connection and try again.';
			} );
	} );

	/* Small helpers shared with the site's own script. */
	window.cw = {
		money: function ( n ) {
			var v = Math.round( n * 100 ) / 100;
			return ( data.currency || '$' ) + v.toLocaleString( 'en-US', { minimumFractionDigits: v % 1 ? 2 : 0, maximumFractionDigits: 2 } );
		},
		get: function ( path, params ) {
			var url = new URL( data.rest + path, window.location.href );
			Object.keys( params || {} ).forEach( function ( k ) { if ( params[ k ] !== '' && params[ k ] != null ) { url.searchParams.set( k, params[ k ] ); } } );
			return fetch( url.toString(), { credentials: 'same-origin' } ).then( function ( r ) { return r.json(); } );
		}
	};
} )();
