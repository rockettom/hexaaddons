/* HexaAddOns - back to top button and reading progress. */
( function () {
	'use strict';
	const button = document.querySelector( '.hxa-top' );
	const bar = document.querySelector( '.hxa-read' );
	const root = document.documentElement;
	if ( ( ! button && ! bar ) || root.dataset.hxaScroll ) return;
	root.dataset.hxaScroll = '1';

	// On a post the end is the end of the text, not of the comments and the footer.
	const text = bar && document.body.classList.contains( 'single' ) ? document.querySelector( '.entry-content, .wp-block-post-content, article' ) : null;
	let wait = false;
	const draw = () => {
		wait = false;
		const y = window.scrollY;
		let end = root.scrollHeight - window.innerHeight;
		if ( text && text.offsetHeight > window.innerHeight ) end = Math.min( end, text.getBoundingClientRect().bottom + y - window.innerHeight );
		root.style.setProperty( '--hxa-read-n', String( end > 0 ? Math.min( 1, Math.max( 0, y / end ) ).toFixed( 4 ) : 0 ) );
		if ( button ) button.classList.toggle( 'is-off', y < Number( button.dataset.after ) );
	};
	const ask = () => {
		if ( ! wait ) {
			wait = true;
			requestAnimationFrame( draw );
		}
	};
	addEventListener( 'scroll', ask, { passive: true } );
	addEventListener( 'resize', ask );
	new ResizeObserver( ask ).observe( document.body );

	if ( button ) {
		button.classList.add( 'is-off' );
		button.hidden = false;
		button.addEventListener( 'click', () => {
			window.scrollTo( { top: 0, behavior: matchMedia( '(prefers-reduced-motion: reduce)' ).matches ? 'auto' : 'smooth' } );
			// The keyboard starts from the top too.
			document.body.tabIndex = -1;
			document.body.focus( { preventScroll: true } );
			document.body.removeAttribute( 'tabindex' );
		} );
		// Stand above other buttons in the same corner (contact, cart).
		const place = () => {
			button.style.setProperty( '--hxa-top-up', '0px' );
			const lift = parseFloat( getComputedStyle( root ).getPropertyValue( '--hxa-lift' ) ) || 0;
			const me = button.getBoundingClientRect();
			let up = 0;
			document.querySelectorAll( '.hxa-chat__btn, .hxa-side-btn, .hxa-dm--float' ).forEach( ( other ) => {
				const r = other.getBoundingClientRect();
				if ( r.width && r.left < me.right && r.right > me.left ) up = Math.max( up, window.innerHeight - r.top - lift - 20 + 12 );
			} );
			button.style.setProperty( '--hxa-top-up', Math.max( 0, up ) + 'px' );
		};
		addEventListener( 'load', place );
		addEventListener( 'resize', place );
		document.addEventListener( 'hxa:corner', place );
		place();
	}
	draw();
}() );
