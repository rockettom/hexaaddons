/* HexaAddOns: own order of posts in the dashboard. Needs jQuery UI Sortable, which is part of WordPress. */
( function ( $ ) {
	'use strict';
	var set = window.hxaOrder, list = $( '#the-list' ), timer, before;
	if ( ! set || ! list.length ) {
		return;
	}
	function ids() {
		return list.children( 'tr[id^="post-"]' ).map( function () { return this.id.slice( 5 ); } ).get().join( ',' );
	}
	function say( text ) {
		window.wp && window.wp.a11y && window.wp.a11y.speak( text );
	}
	function save() {
		if ( ids() === before ) {
			return;
		}
		before = ids();
		$.post( window.ajaxurl, { action: 'hexa_addons_order', nonce: set.nonce, type: set.type, ids: before } ).done( function () {
			say( set.saved );
			if ( set.tree ) { // Pages under a moved page go with it.
				window.location.reload();
			}
		} ).fail( function () {
			before = '';
			say( set.error );
			window.alert( set.error );
		} );
	}
	before = ids();
	list.sortable( {
		items: '> tr[id^="post-"]',
		handle: '.hxa-order__handle',
		cancel: '',
		axis: 'y',
		placeholder: 'hxa-order__place',
		helper: function ( e, row ) {
			var copy = row.clone();
			copy.children().each( function ( i ) { $( this ).width( row.children().eq( i ).width() ); } );
			return copy.width( row.width() );
		},
		update: save
	} );
	list.on( 'keydown', '.hxa-order__handle', function ( e ) {
		var row = $( this ).closest( 'tr' ), other;
		if ( e.key !== 'ArrowUp' && e.key !== 'ArrowDown' ) {
			return;
		}
		e.preventDefault();
		other = row[ e.key === 'ArrowUp' ? 'prevAll' : 'nextAll' ]( 'tr[id^="post-"]' ).first();
		if ( other.length ) {
			row[ e.key === 'ArrowUp' ? 'insertBefore' : 'insertAfter' ]( other );
			this.focus();
			clearTimeout( timer );
			timer = setTimeout( save, set.tree ? 1500 : 600 );
		}
	} );
}( window.jQuery ) );
