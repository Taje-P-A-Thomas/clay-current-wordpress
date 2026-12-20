/* Clay & Current: the bag, live shop filters, the product page and checkout.
   Two engines sit under the same bag:
   - the theme's own: the bag lives in this browser, and prices, stock and totals come from the site;
   - WooCommerce (when window.clayWoo is set): the bag is WooCommerce's cart, reached through
     its Store API, and checkout is WooCommerce's. */
( function () {
	'use strict';
	var d = document;
	var cw = window.cw;
	var KEY = 'clay_bag_v1';
	var esc = function ( s ) { var t = d.createElement( 'div' ); t.textContent = s == null ? '' : String( s ); return t.innerHTML; };
	var plain = function ( s ) { var t = d.createElement( 'textarea' ); t.innerHTML = String( s == null ? '' : s ).replace( /<[^>]*>/g, '' ); return t.value; };
	var slug = function ( s ) { return String( s ).toLowerCase().replace( /[^a-z0-9]+/g, '-' ).replace( /^-|-$/g, '' ); };
	var post = function ( path, body ) {
		return fetch( window.cwData.rest + path, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify( body ), credentials: 'same-origin' } ).then( function ( r ) { return r.json(); } );
	};
	var changed = function ( q ) { d.dispatchEvent( new CustomEvent( 'clay:bag', { detail: q || null } ) ); };

	/* ---------- The theme's own bag (stored in this browser) ---------- */
	var localBag = {
		items: function () {
			try { var v = JSON.parse( localStorage.getItem( KEY ) || '[]' ); return Array.isArray( v ) ? v : []; } catch ( e ) { return []; }
		},
		save: function ( items ) {
			try { localStorage.setItem( KEY, JSON.stringify( items ) ); } catch ( e ) {}
			changed();
		},
		ready: function () { return Promise.resolve(); },
		add: function ( id, variant, vid, qty ) {
			var items = localBag.items();
			var hit = items.filter( function ( i ) { return i.id === id && i.variant === variant; } )[ 0 ];
			if ( hit ) { hit.qty += qty; } else { items.push( { id: id, variant: variant, qty: qty } ); }
			localBag.save( items );
			return Promise.resolve();
		},
		set: function ( id, variant, qty ) {
			localBag.save( localBag.items().map( function ( i ) { if ( i.id === id && i.variant === variant ) { i.qty = qty; } return i; } ).filter( function ( i ) { return i.qty > 0; } ) );
			return Promise.resolve();
		},
		has: function ( id, variant ) { return ( localBag.items().filter( function ( i ) { return i.id === id && i.variant === variant; } )[ 0 ] || { qty: 0 } ).qty; },
		count: function () { return localBag.items().reduce( function ( n, i ) { return n + i.qty; }, 0 ); },
		/* Ask the site to price the bag, and quietly fix it if stock has changed. */
		quote: function ( delivery ) {
			return post( 'cart', { items: localBag.items(), delivery: delivery || '' } ).then( function ( q ) {
				var fixed = ( q.lines || [] ).map( function ( l ) { return { id: l.id, variant: l.variant, qty: l.qty }; } ).filter( function ( i ) { return i.qty > 0; } );
				if ( JSON.stringify( fixed ) !== JSON.stringify( localBag.items() ) ) {
					try { localStorage.setItem( KEY, JSON.stringify( fixed ) ); } catch ( e ) {}
					paintBadge();
				}
				return q;
			} );
		}
	};

	/* ---------- WooCommerce's cart, through the Store API ---------- */
	var wooBag = function ( cfg ) {
		var nonce = cfg.nonce || '';
		var state = null;
		var n = parseInt( cfg.count, 10 ) || 0;
		var loading = null;
		var call = function ( method, path, body ) {
			var headers = { 'Content-Type': 'application/json' };
			if ( nonce ) { headers.Nonce = nonce; }
			return fetch( cfg.api + path, { method: method, headers: headers, credentials: 'same-origin', body: body ? JSON.stringify( body ) : undefined } ).then( function ( r ) {
				nonce = r.headers.get( 'Nonce' ) || nonce;
				return r.json().catch( function () { return {}; } ).then( function ( j ) {
					if ( ! r.ok ) { throw new Error( plain( j && j.message ? j.message : 'Something went wrong. Please try again.' ) ); }
					return j;
				} );
			} );
		};
		/* Turn WooCommerce's cart into the shape the drawer draws. Amounts come in the currency's smallest unit. */
		var take = function ( c ) {
			var unit = Math.pow( 10, ( c.totals && c.totals.currency_minor_unit ) || 0 );
			var money = function ( v ) { return ( parseInt( v, 10 ) || 0 ) / unit; };
			var lines = ( c.items || [] ).map( function ( i ) {
				var colour = ( i.variation || [] ).map( function ( v ) { return plain( v.value ); } ).join( ', ' );
				var title = plain( i.name );
				if ( colour && title.slice( -( colour.length + 3 ) ) === ' - ' + colour ) { title = title.slice( 0, -( colour.length + 3 ) ); }
				var price = money( i.prices.price );
				var regular = money( i.prices.regular_price );
				var max = i.quantity_limits && i.quantity_limits.maximum ? i.quantity_limits.maximum : 99;
				return {
					id: i.key, vid: i.id, variant: slug( colour || 'standard' ), title: title, colour: colour, qty: i.quantity, max: max,
					price: price, was: regular > price ? regular : 0, line: money( i.totals.line_subtotal ),
					note: i.low_stock_remaining ? 'Only ' + i.low_stock_remaining + ' left' : '',
					url: i.permalink, image: i.images && i.images[ 0 ] ? i.images[ 0 ].thumbnail : ''
				};
			} );
			var sub = money( c.totals ? c.totals.total_items : 0 );
			var free = parseFloat( cfg.freeOver ) || 0;
			state = {
				lines: lines, count: c.items_count || 0, subtotal: sub, shipping: null, total: sub,
				free_over: free, free_left: free > 0 ? Math.max( 0, free - sub ) : 0, is_free: free > 0 && sub >= free,
				errors: ( c.errors || [] ).map( function ( e ) { return plain( e.message ); } )
			};
			n = state.count;
			return state;
		};
		var load = function () { return call( 'GET', 'cart' ).then( take ); };
		var ready = function () { return state ? Promise.resolve( state ) : ( loading = loading || load() ); };
		var mutate = function ( path, body ) {
			return ready().then( function () { return call( 'POST', path, body ); } ).then( function ( c ) { var q = take( c ); changed( q ); return q; } );
		};
		return {
			ready: ready,
			count: function () { return n; },
			has: function ( id, variant, vid ) {
				return ( state ? state.lines : [] ).filter( function ( l ) { return vid ? l.vid === vid : l.variant === variant; } ).reduce( function ( t, l ) { return t + l.qty; }, 0 );
			},
			quote: function () { return load(); },
			add: function ( id, variant, vid, qty ) { return mutate( 'cart/add-item', { id: vid || id, quantity: qty } ); },
			set: function ( key, variant, qty ) {
				return qty > 0 ? mutate( 'cart/update-item', { key: key, quantity: qty } ) : mutate( 'cart/remove-item', { key: key } );
			}
		};
	};

	var bag = window.clayWoo ? wooBag( window.clayWoo ) : localBag;

	/* Header count badge. */
	var paintBadge = function () {
		var n = bag.count();
		d.querySelectorAll( '[data-clay-count-badge]' ).forEach( function ( b ) { b.textContent = n; b.hidden = ! n; } );
		d.querySelectorAll( '[data-clay-open-cart]' ).forEach( function ( b ) { b.setAttribute( 'aria-label', n ? 'Open your bag, ' + n + ( n === 1 ? ' item' : ' items' ) : 'Open your bag' ); } );
	};
	d.addEventListener( 'clay:bag', paintBadge );
	paintBadge();

	/* ---------- Drawing bag lines (drawer and checkout share this) ---------- */
	var lineHtml = function ( l, editable ) {
		var meta = [ l.colour, editable ? '' : 'Qty ' + l.qty ].filter( Boolean ).join( ' · ' );
		var html = '<div class="clay-line" data-id="' + l.id + '" data-variant="' + esc( l.variant ) + '">';
		html += l.image ? '<a href="' + esc( l.url ) + '"><img src="' + esc( l.image ) + '" alt=""></a>' : '<span></span>';
		html += '<div><p class="clay-line__title"><a href="' + esc( l.url ) + '">' + esc( l.title ) + '</a></p><p class="clay-line__meta">' + esc( meta ) + ( l.note ? ' <span class="clay-line__note">' + esc( l.note ) + '</span>' : '' ) + '</p>';
		if ( editable ) {
			html += '<div class="clay-qty"><button type="button" data-line-qty="-1" aria-label="One fewer ' + esc( l.title ) + '">−</button><input type="number" value="' + l.qty + '" min="0" max="' + l.max + '" aria-label="Quantity of ' + esc( l.title ) + '" data-line-input><button type="button" data-line-qty="1" aria-label="One more ' + esc( l.title ) + '"' + ( l.qty >= l.max ? ' disabled' : '' ) + '>+</button></div>';
		}
		html += '</div><div class="clay-line__price">' + ( l.was ? '<del class="clay-price"><span>' + cw.money( l.was * l.qty ) + '</span></del><br>' : '' ) + cw.money( l.line );
		html += editable ? '<button type="button" class="clay-line__remove" data-line-remove>Remove</button>' : '';
		return html + '</div></div>';
	};

	var shipHtml = function ( q ) {
		if ( ! q.count || ! q.free_over ) { return ''; }
		var pct = Math.min( 100, Math.round( q.subtotal / q.free_over * 100 ) );
		var msg = q.is_free ? 'You\'ve unlocked <strong>free delivery</strong> anywhere in Jamaica.' : 'Add <strong>' + cw.money( q.free_left ) + '</strong> more for free delivery.';
		return '<p>' + msg + '</p><div class="clay-ship__bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' + pct + '" aria-label="Progress to free delivery"><i style="width:' + pct + '%"></i></div>';
	};

	var quote = function ( delivery ) { return bag.quote( delivery ); };

	/* ---------- Drawer ---------- */
	var drawer = d.querySelector( '[data-clay-drawer]' );
	var lastFocus = null;
	var emptyDrawer = function () {
		drawer.querySelector( '[data-clay-lines]' ).innerHTML = '<p class="clay-drawer__empty">Your bag is empty.</p><p style="text-align:center"><a class="cw-btn cw-btn--ghost" href="' + window.cwData.home + 'shop/">Browse the shop</a></p>';
		drawer.querySelector( '[data-clay-foot]' ).hidden = true;
		drawer.querySelector( '[data-clay-ship]' ).innerHTML = '';
	};
	var paintDrawer = function ( q ) {
		if ( ! drawer ) { return; }
		var body = drawer.querySelector( '[data-clay-lines]' );
		body.removeAttribute( 'aria-busy' );
		if ( ! q.lines || ! q.lines.length ) { emptyDrawer(); return; }
		body.innerHTML = q.lines.map( function ( l ) { return lineHtml( l, true ); } ).join( '' ) + ( q.errors.length ? '<p class="clay-alert">' + q.errors.map( esc ).join( '<br>' ) + '</p>' : '' );
		drawer.querySelector( '[data-clay-ship]' ).innerHTML = shipHtml( q );
		drawer.querySelector( '[data-clay-subtotal]' ).textContent = cw.money( q.subtotal );
		drawer.querySelector( '[data-clay-foot]' ).hidden = false;
	};
	var renderDrawer = function () {
		if ( ! drawer ) { return; }
		if ( ! bag.count() && ! window.clayWoo ) { emptyDrawer(); return; }
		var body = drawer.querySelector( '[data-clay-lines]' );
		body.setAttribute( 'aria-busy', 'true' );
		quote().then( function ( q ) { paintBadge(); paintDrawer( q ); } ).catch( function () { body.removeAttribute( 'aria-busy' ); } );
	};
	var openDrawer = function () {
		if ( ! drawer ) { return; }
		lastFocus = d.activeElement;
		drawer.hidden = false;
		renderDrawer();
		requestAnimationFrame( function () { drawer.classList.add( 'is-open' ); drawer.querySelector( '.clay-drawer__panel' ).focus(); } );
		d.documentElement.classList.add( 'cw-noscroll' );
	};
	var closeDrawer = function () {
		if ( ! drawer || drawer.hidden ) { return; }
		drawer.classList.remove( 'is-open' );
		d.documentElement.classList.remove( 'cw-noscroll' );
		setTimeout( function () { drawer.hidden = true; }, 350 );
		if ( lastFocus ) { lastFocus.focus(); }
	};
	d.addEventListener( 'click', function ( e ) {
		if ( e.target.closest( '[data-clay-open-cart]' ) ) { openDrawer(); }
		if ( e.target.closest( '[data-clay-close-cart]' ) ) { closeDrawer(); }
	} );
	d.addEventListener( 'keydown', function ( e ) {
		if ( e.key === 'Escape' ) { closeDrawer(); closeFilters(); }
		if ( e.key === 'Tab' && drawer && ! drawer.hidden ) {
			var f = drawer.querySelectorAll( 'a[href],button:not([disabled]),input' );
			if ( ! f.length ) { return; }
			if ( e.shiftKey && d.activeElement === f[ 0 ] ) { e.preventDefault(); f[ f.length - 1 ].focus(); } else if ( ! e.shiftKey && d.activeElement === f[ f.length - 1 ] ) { e.preventDefault(); f[ 0 ].focus(); }
		}
	} );

	/* Quantity changes and removals inside the drawer or checkout. */
	/* Own bag lines are keyed by product ID; WooCommerce lines by the cart's own key. */
	var lineOf = function ( el ) {
		var l = el.closest( '.clay-line' );
		if ( ! l ) { return null; }
		var id = l.getAttribute( 'data-id' );
		return { id: /^\d+$/.test( id ) ? parseInt( id, 10 ) : id, variant: l.getAttribute( 'data-variant' ), el: l };
	};
	var setLine = function ( l, q ) {
		l.el.style.opacity = '.5';
		bag.set( l.id, l.variant, q ).catch( function ( err ) { notify( err.message ); renderDrawer(); } );
	};
	d.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( '[data-line-qty],[data-line-remove]' );
		if ( ! b ) { return; }
		var l = lineOf( b );
		if ( ! l ) { return; }
		var input = l.el.querySelector( '[data-line-input]' );
		var now = input ? parseInt( input.value, 10 ) || 0 : 0;
		setLine( l, b.hasAttribute( 'data-line-remove' ) ? 0 : Math.max( 0, now + parseInt( b.getAttribute( 'data-line-qty' ), 10 ) ) );
	} );
	d.addEventListener( 'change', function ( e ) {
		if ( ! e.target.matches( '[data-line-input]' ) ) { return; }
		var l = lineOf( e.target );
		setLine( l, Math.max( 0, parseInt( e.target.value, 10 ) || 0 ) );
	} );
	d.addEventListener( 'clay:bag', function ( e ) {
		paintBadge();
		if ( drawer && ! drawer.hidden ) {
			if ( e.detail ) { paintDrawer( e.detail ); } else { renderDrawer(); }
		}
		renderSummary();
	} );

	/* A small note after adding, with a shortcut to the bag. */
	var toast = d.querySelector( '[data-clay-toast]' );
	var toastTimer;
	var notify = function ( text ) {
		if ( ! toast ) { return; }
		toast.innerHTML = '<span>' + esc( text ) + '</span><button type="button" data-clay-open-cart>View bag</button>';
		toast.classList.add( 'is-on' );
		clearTimeout( toastTimer );
		toastTimer = setTimeout( function () { toast.classList.remove( 'is-on' ); }, 3800 );
		d.querySelectorAll( '.clay-bag-btn' ).forEach( function ( b ) { b.classList.remove( 'is-bump' ); void b.offsetWidth; b.classList.add( 'is-bump' ); } );
	};

	/* Quick add from a product card. */
	d.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( '[data-clay-add]' );
		if ( ! b ) { return; }
		e.preventDefault();
		var title = b.closest( '.clay-card' ).querySelector( '.clay-card__title' ).textContent;
		b.disabled = true;
		bag.add( parseInt( b.getAttribute( 'data-clay-add' ), 10 ), b.getAttribute( 'data-variant' ), parseInt( b.getAttribute( 'data-vid' ), 10 ) || 0, 1 ).then( function () {
			notify( title + ' added to your bag' );
		} ).catch( function ( err ) { notify( err.message ); } ).then( function () { b.disabled = false; } );
	} );

	/* ---------- Product page ---------- */
	var product = d.querySelector( '[data-clay-product]' );
	if ( product ) {
		var form = product.querySelector( '[data-clay-buy]' );
		var qty = form.querySelector( 'input[name=qty]' );
		var stockEl = form.querySelector( '[data-clay-stock]' );
		var addBtn = form.querySelector( '[data-clay-add-btn]' );
		var shots = product.querySelectorAll( '.clay-gallery__shot' );
		var thumbs = product.querySelectorAll( '.clay-thumb' );
		var showShot = function ( i ) {
			shots.forEach( function ( s, n ) { s.classList.toggle( 'is-on', n === i ); } );
			thumbs.forEach( function ( t, n ) { t.classList.toggle( 'is-on', n === i ); } );
		};
		var chosen = function () { return form.querySelector( 'input[name=variant]:checked' ) || form.querySelector( 'input[name=variant]' ); };
		var paintStock = function () {
			var v = chosen();
			var s = parseInt( v.getAttribute( 'data-stock' ), 10 );
			var nameEl = form.querySelector( '[data-clay-colour-name]' );
			if ( nameEl && v.getAttribute( 'data-name' ) ) { nameEl.textContent = v.getAttribute( 'data-name' ); }
			stockEl.className = 'clay-stock' + ( s < 1 ? ' is-out' : ( s <= 3 ? ' is-low' : '' ) );
			stockEl.textContent = s < 1 ? 'Sold out in this colour' : ( s <= 3 ? 'Only ' + s + ' left in this colour' : 'In stock, ready to ship' );
			qty.max = Math.max( 1, s );
			if ( parseInt( qty.value, 10 ) > s ) { qty.value = Math.max( 1, s ); }
			addBtn.disabled = s < 1;
			addBtn.textContent = s < 1 ? 'Sold out' : 'Add to bag';
			shots.forEach( function ( sh, n ) { if ( sh.getAttribute( 'data-shot' ) === v.value ) { showShot( n ); } } );
		};
		form.addEventListener( 'change', function ( e ) { if ( e.target.name === 'variant' ) { paintStock(); } } );
		form.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( '[data-qty]' );
			if ( ! b ) { return; }
			var n = ( parseInt( qty.value, 10 ) || 1 ) + parseInt( b.getAttribute( 'data-qty' ), 10 );
			qty.value = Math.min( parseInt( qty.max, 10 ) || 99, Math.max( 1, n ) );
		} );
		thumbs.forEach( function ( t, n ) { t.addEventListener( 'click', function () { showShot( n ); } ); } );
		form.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			var v = chosen();
			var n = Math.max( 1, parseInt( qty.value, 10 ) || 1 );
			var pid = parseInt( form.product.value, 10 );
			var vid = parseInt( v.getAttribute( 'data-vid' ), 10 ) || 0;
			var s = parseInt( v.getAttribute( 'data-stock' ), 10 );
			addBtn.disabled = true;
			bag.ready().then( function () {
				var inBag = bag.has( pid, v.value, vid );
				if ( inBag + n > s ) {
					stockEl.className = 'clay-stock is-low';
					stockEl.textContent = inBag >= s ? 'You already have all ' + s + ' in your bag' : 'Only ' + ( s - inBag ) + ' more available';
					return;
				}
				return bag.add( pid, v.value, vid, n ).then( function () {
					notify( n + ' × ' + product.querySelector( '.clay-buy__title' ).textContent + ( v.getAttribute( 'data-name' ) ? ' (' + v.getAttribute( 'data-name' ) + ')' : '' ) + ' added' );
				} );
			} ).catch( function ( err ) { notify( err.message ); } ).then( function () { addBtn.disabled = s < 1; } );
		} );
		paintStock();
	}

	/* ---------- Shop filters: update the grid without reloading ---------- */
	var shop = d.querySelector( '[data-clay-shop]' );
	var filters = shop && shop.querySelector( '[data-clay-filters]' );
	var scrim;
	var openFilters = function () {
		if ( ! filters ) { return; }
		filters.classList.add( 'is-open' );
		scrim = d.createElement( 'div' );
		scrim.className = 'clay-scrim';
		scrim.addEventListener( 'click', closeFilters );
		d.body.appendChild( scrim );
		d.documentElement.classList.add( 'cw-noscroll' );
		filters.querySelector( '[data-clay-filters-close]' ).focus();
	};
	function closeFilters() {
		if ( ! filters || ! filters.classList.contains( 'is-open' ) ) { return; }
		filters.classList.remove( 'is-open' );
		if ( scrim ) { scrim.remove(); scrim = null; }
		d.documentElement.classList.remove( 'cw-noscroll' );
	}
	if ( shop ) {
		var grid = shop.querySelector( '[data-clay-grid]' );
		var count = shop.querySelector( '[data-clay-count]' );
		var sort = shop.querySelector( '[data-clay-sort]' );
		var range = filters.querySelector( 'input[type=range]' );
		var out = filters.querySelector( '[data-clay-max-out]' );
		var seq = 0;
		var params = function () {
			var p = {};
			new FormData( filters ).forEach( function ( v, k ) { if ( v !== '' ) { p[ k ] = v; } } );
			if ( p.max && parseInt( p.max, 10 ) >= parseInt( range.getAttribute( 'data-ceiling' ), 10 ) ) { delete p.max; }
			if ( sort.value !== 'featured' ) { p.sort = sort.value; }
			return p;
		};
		var refresh = function () {
			var p = params();
			var mine = ++seq;
			var url = new URL( window.location.href );
			url.search = new URLSearchParams( p ).toString();
			history.replaceState( null, '', url.toString() );
			grid.classList.add( 'is-loading' );
			cw.get( 'products', p ).then( function ( r ) {
				if ( mine !== seq ) { return; }
				grid.innerHTML = r.html;
				count.textContent = r.label;
				grid.classList.remove( 'is-loading' );
				grid.querySelectorAll( '.reveal' ).forEach( function ( el ) { el.classList.add( 'is-in' ); } );
			} ).catch( function () { grid.classList.remove( 'is-loading' ); } );
		};
		var timer;
		filters.addEventListener( 'change', refresh );
		range.addEventListener( 'input', function () {
			out.textContent = cw.money( parseInt( range.value, 10 ) );
			clearTimeout( timer );
			timer = setTimeout( refresh, 250 );
		} );
		filters.addEventListener( 'submit', function ( e ) { e.preventDefault(); refresh(); } );
		sort.addEventListener( 'change', refresh );
		shop.addEventListener( 'click', function ( e ) {
			if ( e.target.closest( '[data-clay-reset]' ) ) {
				filters.reset();
				filters.querySelectorAll( 'input[type=radio][value=""]' ).forEach( function ( r ) { r.checked = true; } );
				filters.querySelectorAll( 'input[type=checkbox]' ).forEach( function ( c ) { c.checked = false; } );
				range.value = range.max;
				out.textContent = cw.money( parseInt( range.max, 10 ) );
				sort.value = 'featured';
				refresh();
			}
			if ( e.target.closest( '[data-clay-filters-open]' ) ) { openFilters(); }
			if ( e.target.closest( '[data-clay-filters-close]' ) ) { closeFilters(); }
		} );
	}

	/* ---------- Checkout ---------- */
	var checkout = d.querySelector( '[data-clay-checkout]' );
	var summary = checkout && checkout.querySelector( '[data-clay-summary]' );
	var coForm = checkout && checkout.querySelector( 'form' );
	var delivery = function () { var c = coForm && coForm.querySelector( 'input[name=delivery]:checked' ); return c ? c.value : ''; };
	var placed = false;
	function renderSummary() {
		if ( ! summary || ! coForm ) { return; }
		if ( placed ) { summary.innerHTML = '<p class="clay-drawer__empty">Thank you. Your order is saved and a confirmation is on its way.</p>'; return; }
		if ( ! bag.count() ) {
			summary.innerHTML = '<p class="clay-drawer__empty">Your bag is empty.</p><p style="text-align:center"><a class="cw-btn" href="' + window.cwData.home + 'shop/">Browse the shop</a></p>';
			coForm.querySelector( '[data-clay-place]' ).disabled = true;
			return;
		}
		quote( delivery() ).then( function ( q ) {
			var html = q.lines.map( function ( l ) { return lineHtml( l, false ); } ).join( '' );
			html += '<dl class="clay-totals"><div><dt>Subtotal</dt><dd>' + cw.money( q.subtotal ) + '</dd></div><div><dt>Delivery</dt><dd>' + ( q.shipping === null ? '—' : ( q.shipping ? cw.money( q.shipping ) : 'Free' ) ) + '</dd></div><div class="is-total"><dt>Total</dt><dd>' + cw.money( q.total ) + '</dd></div></dl>';
			html += q.free_over && ! q.is_free ? '<div class="clay-ship" style="margin:1rem -0.2rem 0;border-radius:6px">' + shipHtml( q ) + '</div>' : '';
			html += q.errors.length ? '<p class="clay-alert">' + q.errors.map( esc ).join( '<br>' ) + '</p>' : '';
			summary.innerHTML = html;
			coForm.querySelector( '[data-clay-place]' ).disabled = ! q.lines.length;
			coForm.querySelector( '[data-clay-place]' ).textContent = 'Place order · ' + cw.money( q.total );
			coForm.querySelectorAll( '.clay-option__price[data-rate]' ).forEach( function ( el ) {
				el.textContent = q.is_free || ! parseFloat( el.getAttribute( 'data-rate' ) ) ? 'Free' : cw.money( parseFloat( el.getAttribute( 'data-rate' ) ) );
			} );
		} );
	}
	if ( coForm ) {
		var address = coForm.querySelector( '[data-clay-address]' );
		var toggleAddress = function () { address.hidden = delivery() === 'pickup'; };
		coForm.addEventListener( 'change', function ( e ) {
			if ( e.target.name === 'delivery' ) { toggleAddress(); renderSummary(); }
		} );
		/* Send the bag with the order. */
		coForm.addEventListener( 'cw:before', function ( e ) { e.detail.items = localBag.items(); } );
		toggleAddress();
		renderSummary();
		d.addEventListener( 'cw:sent', function ( e ) {
			if ( e.detail.form !== 'order' ) { return; }
			placed = true;
			localBag.save( [] );
			window.scrollTo( { top: 0, behavior: 'smooth' } );
		} );
	}

	/* Keep tabs in step: a bag changed in another tab updates this one. */
	if ( ! window.clayWoo ) {
		window.addEventListener( 'storage', function ( e ) { if ( e.key === KEY ) { changed(); } } );
	}
} )();
