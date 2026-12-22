/* HexaAddOns - animated headline. Without this script the first word and the finished highlight are shown. */
( function () {
	if ( window.hxaHeadline ) return;
	window.hxaHeadline = true;
	var still = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	/** Calls fn( visible ) when the element comes into view or leaves it. */
	function watch( el, fn ) {
		if ( ! window.IntersectionObserver ) { fn( true ); return; }
		new IntersectionObserver( function ( list ) { fn( list[ list.length - 1 ].isIntersecting ); }, { threshold: 0.2 } ).observe( el );
	}

	function mark( h ) {
		if ( still ) return;
		h.classList.add( 'is-wait' );
		watch( h, function ( seen ) {
			if ( ! seen || h.classList.contains( 'is-drawn' ) ) return;
			h.classList.add( 'is-drawn' );
			h.classList.remove( 'is-wait' );
			setTimeout( function () { h.classList.add( 'is-end' ); }, 1300 );
		} );
	}

	function rotate( h, effect ) {
		var box = h.querySelector( '.hxa-hl__words' );
		var words = Array.prototype.slice.call( box ? box.children : [] );
		if ( still || words.length < 2 ) return;
		var pause = ( parseFloat( h.getAttribute( 'data-pause' ) ) || 2 ) * 1000;
		var once = h.hasAttribute( 'data-once' );
		var texts = words.map( function ( w ) { return w.textContent; } );
		var at = 0, timer = 0, seen = false, hover = false;
		var typing = effect === 'type';
		box.classList.add( 'is-ready' );

		function width() {
			// Transforms (zoom) change getBoundingClientRect, so the layout width is used.
			if ( typing ) return;
			box.style.setProperty( '--hxa-hl-max', h.clientWidth + 'px' );
			box.style.width = ( words[ at ].offsetWidth + 1 ) + 'px';
		}
		function wait( ms, fn ) {
			clearTimeout( timer );
			timer = setTimeout( function () {
				if ( ! seen || hover ) { wait( 300, fn ); return; }
				fn();
			}, ms );
		}
		function last() { return once && at === words.length - 1; }
		function finish() { box.classList.add( 'is-done' ); }
		function show( i ) {
			words.forEach( function ( w, n ) {
				w.classList.toggle( 'is-off', n === at && n !== i );
				w.classList.toggle( 'is-on', n === i );
			} );
			at = i;
		}
		function next() {
			show( ( at + 1 ) % words.length );
			width();
			if ( last() ) finish(); else wait( pause + 450, next );
		}
		function chars( i ) { return window.Intl && Intl.Segmenter ? Array.from( new Intl.Segmenter().segment( texts[ i ] ), function ( s ) { return s.segment; } ) : Array.from( texts[ i ] ); }
		function erase() {
			var now = chars( at ), n = now.length;
			( function step() {
				n--;
				// The last character becomes an empty space of no width, so the line keeps its height.
				words[ at ].textContent = n > 0 ? now.slice( 0, n ).join( '' ) : '\u200b';
				if ( n > 0 ) { wait( 35, step ); return; }
				var old = at;
				show( ( at + 1 ) % words.length );
				words[ old ].textContent = texts[ old ];
				words[ at ].textContent = '\u200b';
				wait( 250, write );
			} )();
		}
		function write() {
			var all = chars( at ), n = 0;
			( function step() {
				n++;
				words[ at ].textContent = all.slice( 0, n ).join( '' );
				if ( n < all.length ) { wait( 70, step ); return; }
				if ( last() ) finish(); else wait( pause, erase );
			} )();
		}
		width();
		if ( document.fonts && document.fonts.ready ) document.fonts.ready.then( width );
		window.addEventListener( 'resize', width );
		h.addEventListener( 'mouseenter', function () { hover = true; } );
		h.addEventListener( 'mouseleave', function () { hover = false; } );
		watch( h, function ( v ) { seen = v; } );
		wait( pause, typing ? erase : next );
	}

	function start() {
		Array.prototype.forEach.call( document.querySelectorAll( '[data-hxa-hl]' ), function ( h ) {
			if ( h.hxaReady || h.closest( '.hxb-preview' ) ) return;
			h.hxaReady = true;
			var kind = h.getAttribute( 'data-hxa-hl' );
			if ( kind === 'mark' ) mark( h ); else rotate( h, kind );
		} );
	}
	if ( document.readyState === 'loading' ) document.addEventListener( 'DOMContentLoaded', start ); else start();
	document.addEventListener( 'hxa:loop', start );
} )();
