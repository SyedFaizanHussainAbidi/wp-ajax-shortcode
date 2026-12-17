/**
 * WP AJAX Shortcode: filters, search and "Load more" for [ajax_posts].
 *
 * Vanilla JavaScript, no jQuery. Response data is inserted with textContent
 * and element properties only (no HTML string parsing), so post titles or
 * excerpts cannot inject markup.
 */
( function () {
	'use strict';

	var settings = window.wpasSettings;
	if ( ! settings || ! window.fetch ) {
		return;
	}

	function el( tag, className, text ) {
		var node = document.createElement( tag );
		if ( className ) {
			node.className = className;
		}
		if ( text ) {
			node.textContent = text;
		}
		return node;
	}

	function safeUrl( url ) {
		try {
			var parsed = new URL( url, window.location.href );
			return parsed.protocol === 'https:' || parsed.protocol === 'http:' ? parsed.href : '';
		} catch ( e ) {
			return '';
		}
	}

	// Must match Post_Formatter::card_html() in PHP.
	function card( item ) {
		var li = el( 'li', 'wpas-card' );
		var url = safeUrl( item.url );

		if ( item.image && safeUrl( item.image.src ) ) {
			var img = el( 'img', 'wpas-card__image' );
			img.src = safeUrl( item.image.src );
			img.alt = item.image.alt || '';
			img.loading = 'lazy';
			img.decoding = 'async';
			li.appendChild( img );
		}

		var h3 = el( 'h3', 'wpas-card__title' );
		var link = el( 'a', '', item.title );
		if ( url ) {
			link.href = url;
		}
		h3.appendChild( link );
		li.appendChild( h3 );

		var time = el( 'time', 'wpas-card__date', item.date );
		time.setAttribute( 'datetime', item.date_iso || '' );
		li.appendChild( time );

		li.appendChild( el( 'p', 'wpas-card__excerpt', item.excerpt ) );
		return li;
	}

	function init( root ) {
		var base;
		try {
			base = JSON.parse( root.getAttribute( 'data-wpas' ) || '{}' );
		} catch ( e ) {
			return;
		}

		var grid = root.querySelector( '.wpas-grid' );
		var status = root.querySelector( '.wpas-status' );
		var more = root.querySelector( '.wpas-more' );
		var search = root.querySelector( '.wpas-search__input' );
		var filters = root.querySelectorAll( '.wpas-filter' );
		var state = { term: '', search: '', page: 1 };
		var controller = null;
		var timer = null;

		function request( useNonce ) {
			var params = new URLSearchParams();
			Object.keys( base ).forEach( function ( key ) {
				params.set( key, base[ key ] );
			} );
			params.set( 'page', String( state.page ) );
			if ( state.term ) {
				params.set( 'term', state.term );
			}
			if ( state.search ) {
				params.set( 'search', state.search );
			}

			var headers = { Accept: 'application/json' };
			if ( useNonce && settings.nonce ) {
				// Keeps logged-in users authenticated (WordPress cookie auth).
				headers[ 'X-WP-Nonce' ] = settings.nonce;
			}

			var url = settings.endpoint + ( settings.endpoint.indexOf( '?' ) === -1 ? '?' : '&' ) + params.toString();
			return fetch( url, {
				headers: headers,
				credentials: 'same-origin',
				signal: controller.signal,
			} );
		}

		function load( append ) {
			if ( controller ) {
				controller.abort();
			}
			controller = new AbortController();
			root.setAttribute( 'aria-busy', 'true' );
			status.textContent = settings.i18n.loading;
			more.disabled = true;

			request( true )
				.then( function ( res ) {
					// A cached page can hold an expired nonce: retry once without it.
					if ( res.status === 403 ) {
						return request( false );
					}
					return res;
				} )
				.then( function ( res ) {
					if ( ! res.ok ) {
						throw new Error( 'HTTP ' + res.status );
					}
					return res.json();
				} )
				.then( function ( data ) {
					if ( ! append ) {
						grid.textContent = '';
					}
					( data.items || [] ).forEach( function ( item ) {
						grid.appendChild( card( item ) );
					} );
					status.textContent = data.total
						? settings.i18n.found.replace( '%d', String( data.total ) )
						: settings.i18n.none;
					more.hidden = data.page >= data.total_pages;
				} )
				.catch( function ( err ) {
					if ( err && err.name === 'AbortError' ) {
						return;
					}
					// Do not show server details to visitors.
					status.textContent = settings.i18n.error;
				} )
				.finally( function () {
					root.removeAttribute( 'aria-busy' );
					more.disabled = false;
				} );
		}

		Array.prototype.forEach.call( filters, function ( button ) {
			button.addEventListener( 'click', function () {
				Array.prototype.forEach.call( filters, function ( b ) {
					b.setAttribute( 'aria-pressed', b === button ? 'true' : 'false' );
				} );
				state.term = button.getAttribute( 'data-term' ) || '';
				state.page = 1;
				load( false );
			} );
		} );

		if ( search ) {
			search.addEventListener( 'input', function () {
				clearTimeout( timer );
				timer = setTimeout( function () {
					state.search = search.value.trim().slice( 0, 100 );
					state.page = 1;
					load( false );
				}, 350 );
			} );
		}

		more.addEventListener( 'click', function () {
			state.page += 1;
			load( true );
		} );
	}

	function boot() {
		Array.prototype.forEach.call( document.querySelectorAll( '.wpas[data-wpas]' ), init );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
} )();
