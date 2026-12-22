/* HexaAddOns - share buttons: small windows, copying the link, printing and the browser's own share menu. */
( function () {
	if ( window.hxaShare ) return;
	window.hxaShare = true;

	function copy( text ) {
		if ( navigator.clipboard && window.isSecureContext ) return navigator.clipboard.writeText( text );
		return new Promise( function ( ok, fail ) {
			var area = document.createElement( 'textarea' );
			area.value = text;
			area.style.cssText = 'position:fixed;top:0;opacity:0';
			document.body.appendChild( area );
			area.select();
			var done = document.execCommand( 'copy' );
			area.remove();
			if ( done ) ok(); else fail();
		} );
	}
	function reveal() {
		Array.prototype.forEach.call( document.querySelectorAll( '[data-hxa-share] li[data-act][hidden]' ), function ( li ) {
			if ( li.getAttribute( 'data-act' ) !== 'native' || navigator.share ) li.hidden = false;
		} );
	}

	document.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest ? e.target.closest( '[data-hxa-share] .hxa-share__btn' ) : null;
		if ( ! btn ) return;
		var box = btn.closest( '[data-hxa-share]' );
		var li = btn.closest( 'li' );
		if ( btn.hasAttribute( 'data-pop' ) ) {
			if ( e.ctrlKey || e.metaKey || e.shiftKey || window.innerWidth < 800 ) return;
			// Falls back to the ordinary link when the window is blocked.
			var win = window.open( btn.href, '_blank', 'width=640,height=560' );
			if ( win ) {
				win.opener = null;
				e.preventDefault();
			}
			return;
		}
		var act = li.getAttribute( 'data-act' );
		var url = box.getAttribute( 'data-url' );
		if ( act === 'copy' ) {
			copy( url ).then( function () {
				var status = box.querySelector( '.hxa-share__status' );
				status.textContent = box.getAttribute( 'data-copied' );
				setTimeout( function () { status.textContent = ''; }, 2500 );
			}, function () {} );
		} else if ( act === 'print' ) {
			window.print();
		} else if ( act === 'native' && navigator.share ) {
			navigator.share( { url: url, title: box.getAttribute( 'data-title' ) } ).catch( function () {} );
		}
	} );
	reveal();
	// Cards added by a loop ("Load more", filters).
	document.addEventListener( 'hxa:loop', reveal );
} )();
