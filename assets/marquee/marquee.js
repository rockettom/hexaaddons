/* HexaAddOns - moving strip: hidden copies of the list, speed in pixels per second, pause button. */
( function () {
	'use strict';
	if ( window.hxaMarquee ) return;
	window.hxaMarquee = true;
	const still = window.matchMedia( '(prefers-reduced-motion: reduce)' );
	const ICON = { pause: 'M6 4h4v16H6zM14 4h4v16h-4z', play: 'M7 4l13 8-13 8z' };
	const seen = 'IntersectionObserver' in window ? new IntersectionObserver( ( list ) => list.forEach( ( e ) => e.target.classList.toggle( 'is-away', ! e.isIntersecting ) ) ) : null;

	function start( box ) {
		if ( box.dataset.on || still.matches ) return;
		box.dataset.on = '1';
		const view = box.querySelector( '.hxa-mq__view' );
		const list = view.querySelector( '.hxa-mq__list' );

		const fit = () => {
			const width = list.offsetWidth;
			if ( ! width || ! view.offsetWidth ) return;
			// Enough lists to cover the strip while one of them moves out.
			const need = Math.min( 40, Math.ceil( view.offsetWidth / width ) + 1 );
			while ( view.children.length < need ) {
				const copy = list.cloneNode( true );
				copy.setAttribute( 'aria-hidden', 'true' );
				copy.inert = true;
				copy.querySelectorAll( 'img' ).forEach( ( i ) => ( i.loading = 'eager' ) );
				view.append( copy );
			}
			while ( view.children.length > need ) view.lastElementChild.remove();
			box.style.setProperty( '--hxa-mq-time', Math.max( 2, width / ( Number( box.dataset.speed ) || 60 ) ) + 's' );
			box.classList.add( 'is-ready' );
		};
		// Pictures loaded later change the width.
		list.querySelectorAll( 'img' ).forEach( ( i ) => ( i.loading = 'eager' ) );
		new ResizeObserver( fit ).observe( list );
		new ResizeObserver( fit ).observe( view );
		if ( seen ) seen.observe( box );

		const button = document.createElement( 'button' );
		button.type = 'button';
		button.className = 'hxa-mq__btn';
		const draw = () => {
			const paused = box.classList.contains( 'is-paused' );
			button.setAttribute( 'aria-label', paused ? box.dataset.lPlay : box.dataset.lPause );
			button.innerHTML = '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="' + ( paused ? ICON.play : ICON.pause ) + '"/></svg>';
		};
		button.addEventListener( 'click', () => { box.classList.toggle( 'is-paused' ); draw(); } );
		draw();
		box.append( button );
	}

	const all = () => document.querySelectorAll( '[data-hxa-mq]' ).forEach( start );
	if ( 'loading' === document.readyState ) document.addEventListener( 'DOMContentLoaded', all );
	else all();
	document.addEventListener( 'hxa:loop', all );
}() );
