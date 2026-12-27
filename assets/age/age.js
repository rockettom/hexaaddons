/* HexaAddOns: age question. */
( function () {
	'use strict';
	var box = document.getElementById( 'hxa-age' );
	if ( ! box || box.hidden ) return;
	var root = document.documentElement, form = box.querySelector( 'form' ), sorry = box.querySelector( '.hxa-age__sorry' ), day = box.querySelector( 'input' ), rest = [];
	if ( box.parentNode !== document.body ) document.body.prepend( box );

	// Everything behind the window is out of reach, also for the keyboard and screen readers.
	function shut() {
		Array.prototype.forEach.call( document.body.children, function ( e ) {
			if ( e !== box && ! e.inert && ! /^(SCRIPT|STYLE)$/.test( e.tagName ) ) {
				e.inert = true;
				rest.push( e );
			}
		} );
	}
	shut();
	var watch = new MutationObserver( shut ); // Windows added later by other scripts.
	watch.observe( document.body, { childList: true } );
	box.querySelector( '.hxa-age__box' ).focus();

	function enter() {
		var days = +box.dataset.days, v = JSON.stringify( { a: +box.dataset.age, t: days ? Math.round( Date.now() / 1000 ) + days * 86400 : 0 } );
		try { ( days ? localStorage : sessionStorage ).setItem( 'hxa-age', v ); } catch ( e ) {}
		watch.disconnect();
		rest.forEach( function ( e ) { e.inert = false; } );
		root.classList.remove( 'hxa-age-on' );
		box.remove();
		document.dispatchEvent( new CustomEvent( 'hexa_addons_age_ok' ) );
	}
	function leave() {
		if ( box.dataset.leave ) {
			location.href = box.dataset.leave;
			return;
		}
		form.hidden = true;
		sorry.hidden = false;
		box.querySelector( '.hxa-age__title' ).hidden = true;
		sorry.focus();
	}
	function age( text ) {
		var p = /^(\d{4})-(\d\d)-(\d\d)$/.exec( text ), now = new Date();
		if ( ! p || +p[ 1 ] < 1900 ) return -1;
		var n = now.getFullYear() - p[ 1 ], m = now.getMonth() + 1 - p[ 2 ];
		return m < 0 || ( m === 0 && now.getDate() < +p[ 3 ] ) ? n - 1 : n;
	}
	form.addEventListener( 'submit', function ( e ) {
		e.preventDefault();
		if ( day ) {
			var n = age( day.value );
			if ( n < 0 ) {
				box.querySelector( '.hxa-age__bad' ).textContent = box.dataset.bad;
				day.focus();
				return;
			}
			if ( n < +box.dataset.age ) return leave();
		}
		enter();
	} );
	var no = box.querySelector( '[data-no]' );
	if ( no ) no.addEventListener( 'click', leave );
}() );
