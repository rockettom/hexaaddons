/* HexaAddOns - "Choose from the library" under address fields of our widgets (HexaBuilder editor). */
( function () {
	'use strict';
	const T = window.hxaMediaField;

	function choose( input, types ) {
		const media = window.wp && window.wp.media;
		if ( ! media ) return;
		// The player helpers are not loaded in this screen; the window calls them on close.
		media.mixin = media.mixin || {};
		if ( ! media.mixin.removeAllPlayers ) media.mixin.removeAllPlayers = () => {};
		if ( ! media.mixin.pauseAllPlayers ) media.mixin.pauseAllPlayers = () => {};
		const frame = media( { title: T.choose, library: { type: types }, multiple: false, button: { text: T.use } } );
		frame.on( 'open', () => frame.content.mode( 'browse' ) );
		frame.on( 'select', () => {
			const file = frame.state().get( 'selection' ).first();
			if ( ! file ) return;
			// The way React notices a change made by a script.
			Object.getOwnPropertyDescriptor( window.HTMLInputElement.prototype, 'value' ).set.call( input, file.get( 'url' ) );
			input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
		} );
		frame.open();
	}

	function update() {
		document.querySelectorAll( '.hxb-inspector .hxb-field' ).forEach( ( field ) => {
			const label = field.querySelector( ':scope > .hxb-field__head label' );
			const input = field.querySelector( ':scope > input' );
			const types = label && input && T.fields[ label.textContent ];
			let button = field.querySelector( ':scope > .hxa-media' );
			if ( ! types ) {
				if ( button ) button.remove();
				return;
			}
			if ( button ) return;
			button = document.createElement( 'button' );
			button.type = 'button';
			button.className = 'hxa-media';
			button.style.cssText = 'margin-top:6px;padding:7px 12px;border:1px solid #94a3b8;border-radius:6px;background:#fff;color:#1e293b;font:inherit;cursor:pointer';
			button.textContent = T.choose;
			button.addEventListener( 'click', () => {
				const now = T.fields[ label.textContent ];
				if ( now ) choose( field.querySelector( ':scope > input' ), now );
			} );
			field.append( button );
		} );
	}

	let wait = false;
	new MutationObserver( () => {
		if ( wait ) return;
		wait = true;
		requestAnimationFrame( () => {
			wait = false;
			update();
		} );
	} ).observe( document.body, { childList: true, subtree: true, characterData: true } );
	update();
}() );
