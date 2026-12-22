/* HexaAddOns - announcement bar: closing, changing messages, countdown, dates. */
( function () {
	'use strict';
	const bar = document.getElementById( 'hxa-bar' );
	if ( ! bar || bar.dataset.on ) return;
	bar.dataset.on = '1';
	const d = bar.dataset;
	const now = () => Date.now() / 1000;

	// Printed in the footer by a theme without "wp_body_open".
	if ( ! bar.classList.contains( 'hxa-bar--bottom' ) && bar.offsetTop > window.innerHeight ) document.body.prepend( bar );

	const size = () => {
		const h = bar.hidden ? 0 : bar.offsetHeight;
		document.documentElement.style.setProperty( '--hxa-bar-size', h + 'px' );
		if ( bar.classList.contains( 'hxa-bar--bottom' ) ) {
			document.body.style.paddingBottom = h ? h + 'px' : '';
			// Buttons in the corners of the screen move above the bar.
			document.documentElement.style.setProperty( '--hxa-lift', h + 'px' );
		}
	};
	new ResizeObserver( size ).observe( bar );
	size();

	const close = bar.querySelector( '.hxa-bar__x' );
	let closed = bar.hidden && ( ! +d.from || now() >= +d.from );
	if ( close ) {
		close.addEventListener( 'click', () => {
			closed = true;
			bar.hidden = true;
			size();
			const days = Number( d.days );
			try {
				if ( days > 0 ) localStorage.setItem( 'hxa-bar-' + d.id, String( Math.round( now() + days * 86400 ) ) );
			} catch ( e ) {}
		} );
	}

	const msgs = [ ...bar.querySelectorAll( '.hxa-bar__msg' ) ];
	if ( msgs.length > 1 ) {
		let at = 0;
		let hold = false;
		bar.addEventListener( 'pointerenter', () => ( hold = true ) );
		bar.addEventListener( 'pointerleave', () => ( hold = false ) );
		setInterval( () => {
			if ( hold || bar.hidden || bar.contains( document.activeElement ) ) return;
			msgs[ at ].classList.remove( 'is-on' );
			at = ( at + 1 ) % msgs.length;
			msgs[ at ].classList.add( 'is-on' );
		}, 5000 );
	}

	const count = bar.querySelector( '.hxa-bar__count' );
	const tick = () => {
		if ( closed ) return;
		const early = +d.from && now() < +d.from;
		const over = +d.to && now() >= +d.to;
		if ( bar.hidden !== Boolean( early || over ) ) {
			bar.hidden = Boolean( early || over );
			size();
		}
		if ( count && ! bar.hidden ) {
			const s = Math.max( 0, Math.floor( +d.to - now() ) );
			const u = count.dataset.units.split( '|' );
			const two = ( n ) => String( n ).padStart( 2, '0' );
			const days = Math.floor( s / 86400 );
			count.textContent = ( days ? days + ' ' + u[ 0 ] + ' ' : '' ) + two( Math.floor( s / 3600 ) % 24 ) + ' ' + u[ 1 ] + ' ' + two( Math.floor( s / 60 ) % 60 ) + ' ' + u[ 2 ] + ' ' + two( s % 60 ) + ' ' + u[ 3 ];
		}
	};
	tick();
	if ( count || +d.from || +d.to ) setInterval( tick, 1000 );
}() );
