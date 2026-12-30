/* HexaAddOns > Modules: filters, search and lists in the settings. Without JavaScript the whole list is shown. No dependencies. */
( function () {
	'use strict';
	// Settings of a module: lists of rows.
	document.addEventListener( 'click', function ( e ) {
		var add = e.target.closest( '[data-hxa-row-add]' );
		var drop = e.target.closest( '[data-hxa-row-remove]' );
		if ( drop ) {
			drop.closest( '.hxa-adm__row' ).remove();
		} else if ( add ) {
			var template = add.parentNode.previousElementSibling;
			var rows = template.previousElementSibling;
			if ( rows.children.length >= Number( rows.dataset.max ) ) return;
			rows.insertAdjacentHTML( 'beforeend', template.innerHTML.replace( /__i__/g, 'n' + Date.now() ) );
			rows.lastElementChild.querySelector( 'input:not([type="hidden"]),select,textarea' ).focus();
		}
	} );

	// Settings of a module: choosing a colour of its own switches off "Colour of the site".
	document.addEventListener( 'input', function ( e ) {
		if ( e.target.hasAttribute( 'data-hxa-own-colour' ) ) e.target.parentNode.querySelector( 'input[type=checkbox]' ).checked = false;
	} );

	// Settings of a module: a picture from the media library.
	document.addEventListener( 'click', function ( e ) {
		var box = e.target.closest( '[data-hxa-image]' );
		if ( ! box || ! e.target.closest( '[data-choose],[data-remove]' ) ) return;
		var set = function ( id, src ) {
			box.querySelector( 'input' ).value = id;
			box.querySelector( 'img' ).src = src;
			box.querySelector( 'img' ).style.display = src ? 'block' : 'none';
			box.querySelector( '[data-remove]' ).hidden = ! id;
		};
		if ( e.target.closest( '[data-remove]' ) ) {
			set( '', '' );
			box.querySelector( '[data-choose]' ).focus();
			return;
		}
		if ( ! window.wp || ! window.wp.media ) return;
		var frame = window.wp.media( { title: box.dataset.title, library: { type: 'image' }, multiple: false } );
		frame.on( 'select', function () {
			var a = frame.state().get( 'selection' ).first().toJSON();
			set( a.id, ( a.sizes && a.sizes.medium || a ).url );
		} );
		frame.open();
	} );

	var bar = document.querySelector( '.hxa-adm__bar' );
	if ( ! bar ) return;
	var all = function ( sel, root ) {
		return Array.prototype.slice.call( ( root || document ).querySelectorAll( sel ) );
	};
	var plain = function ( s ) {
		return String( s ).toLowerCase().replace( /ł/g, 'l' ).normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' );
	};
	var tabs = all( '.hxa-adm__tabs button', bar );
	var search = bar.querySelector( 'input' );
	var groups = all( '.hxa-adm__group' );
	var cards = all( '.hxa-adm__card' );
	var none = document.querySelector( '.hxa-adm__none' );
	var current = '';

	var fits = function ( card, filter ) {
		return ! filter || ( filter === 'on' ? card.querySelector( '.hxa-adm__switch' ).checked : card.dataset.tier === filter );
	};
	var refresh = function () {
		var words = plain( search.value ).split( /\s+/ ).filter( Boolean );
		cards.forEach( function ( c ) {
			var text = plain( c.dataset.search );
			c.hidden = ! ( fits( c, current ) && words.every( function ( w ) { return text.indexOf( w ) !== -1; } ) );
		} );
		groups.forEach( function ( g ) {
			var n = all( '.hxa-adm__card:not([hidden])', g ).length;
			g.hidden = ! n;
			g.querySelector( 'h2 small' ).textContent = n;
		} );
		none.hidden = groups.some( function ( g ) { return ! g.hidden; } );
	};
	var count = function () {
		tabs.forEach( function ( t ) {
			t.querySelector( 'small' ).textContent = cards.filter( function ( c ) { return fits( c, t.dataset.filter ); } ).length;
		} );
	};

	bar.hidden = false;
	count();
	tabs.forEach( function ( t ) {
		t.addEventListener( 'click', function () {
			current = t.dataset.filter;
			tabs.forEach( function ( x ) { x.setAttribute( 'aria-pressed', String( x === t ) ); } );
			refresh();
		} );
	} );
	search.addEventListener( 'input', refresh );
	bar.querySelector( '[data-hxa-basic]' ).addEventListener( 'click', function () {
		cards.forEach( function ( c ) {
			var on = c.dataset.basic === '1';
			c.querySelector( '.hxa-adm__switch' ).checked = on;
			c.classList.toggle( 'is-off', ! on );
		} );
		count();
		refresh();
	} );
	document.addEventListener( 'change', function ( e ) {
		var card = e.target.classList.contains( 'hxa-adm__switch' ) && e.target.closest( '.hxa-adm__card' );
		if ( ! card ) return;
		card.classList.toggle( 'is-off', ! e.target.checked ); // It stays in view under "Switched on" until the next filter, so a slip can be undone.
		count();
	} );
}() );
