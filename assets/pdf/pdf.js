/* HexaAddOns - PDF file drawn with PDF.js (in the pdfjs folder), page by page as the visitor gets to them. */
( function () {
	'use strict';
	if ( window.hxaPdf ) return;
	window.hxaPdf = true;
	const ICON = {
		prev: 'M15 5l-7 7 7 7', next: 'M9 5l7 7-7 7', in: 'M12 5v14M5 12h14', out: 'M5 12h14',
		full: 'M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5', exit: 'M6 6l12 12M18 6L6 18', save: 'M12 4v11M7 11l5 5 5-5M5 20h14',
	};
	let library = null;

	function lib( base, ver ) {
		if ( ! library ) {
			library = import( base + 'pdf.min.js?ver=' + ver ).then( ( m ) => {
				m.GlobalWorkerOptions.workerSrc = base + 'pdf.worker.min.js?ver=' + ver;
				return m;
			} );
			library.catch( () => ( library = null ) );
		}
		return library;
	}

	const make = ( tag, cls, parent ) => {
		const el = document.createElement( tag );
		if ( cls ) el.className = cls;
		if ( parent ) parent.append( el );
		return el;
	};

	class Viewer {
		constructor( root ) {
			this.root = root;
			this.text = JSON.parse( root.dataset.text );
			this.mode = root.dataset.hxaPdf;
			this.link = root.querySelector( '.hxa-pdf__open a' );
			this.zoom = 1;
			this.now = 1;
			this.pages = [];
		}

		button( name, parent, act ) {
			const b = make( 'button', 'hxa-pdf__btn hxa-pdf__btn--' + name, parent );
			b.type = 'button';
			b.title = this.text[ name ];
			b.setAttribute( 'aria-label', this.text[ name ] );
			b.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="' + ICON[ name ] + '"/></svg>';
			b.addEventListener( 'click', act );
			return b;
		}

		build() {
			const box = ( this.box = make( 'div', 'hxa-pdf__box' ) );
			const name = this.link.querySelector( 'span' ).firstChild.textContent.trim();
			box.setAttribute( 'role', 'group' );
			box.setAttribute( 'aria-label', name );
			const bar = make( 'div', 'hxa-pdf__bar', box );
			make( 'span', 'hxa-pdf__name', bar ).textContent = name;
			this.prev = this.button( 'prev', bar, () => this.go( this.now - 1 ) );
			const nr = make( 'span', 'hxa-pdf__nr', bar );
			this.input = make( 'input', '', nr );
			this.input.type = 'number';
			this.input.min = 1;
			this.input.value = 1;
			this.input.setAttribute( 'aria-label', this.text.page );
			this.input.addEventListener( 'change', () => this.go( Number( this.input.value ) || 1 ) );
			this.total = make( 'span', '', nr );
			this.next = this.button( 'next', bar, () => this.go( this.now + 1 ) );
			this.out = this.button( 'out', bar, () => this.scale( this.zoom / 1.25 ) );
			this.in = this.button( 'in', bar, () => this.scale( this.zoom * 1.25 ) );
			if ( 'save' in this.root.dataset ) {
				this.button( 'save', bar, () => {
					const a = document.createElement( 'a' );
					a.href = this.link.href;
					a.download = '';
					a.click();
				} );
			}
			this.fullButton = this.button( 'full', bar, () => this.full( ! box.classList.contains( 'is-full' ) ) );
			this.view = make( 'div', 'hxa-pdf__view', box );
			this.view.tabIndex = 0;
			this.view.setAttribute( 'role', 'region' );
			this.view.setAttribute( 'aria-label', name );
			this.message( this.text.wait );
			this.root.prepend( box );
			box.addEventListener( 'keydown', ( e ) => {
				if ( 'Escape' === e.key && box.classList.contains( 'is-full' ) ) {
					e.stopPropagation();
					this.full( false );
				} else if ( e.target !== this.input && ( 'ArrowRight' === e.key || 'ArrowLeft' === e.key ) && this.zoom <= 1 ) {
					e.preventDefault();
					this.go( this.now + ( 'ArrowRight' === e.key ? 1 : -1 ) );
				} else if ( 'Tab' === e.key && box.classList.contains( 'is-full' ) ) {
					// Keep the keyboard inside while the file covers the page.
					const all = [ ...box.querySelectorAll( 'button:not(:disabled),input,a[href],[tabindex="0"]' ) ].filter( ( x ) => x.offsetParent );
					const edge = e.shiftKey ? all[ 0 ] : all[ all.length - 1 ];
					if ( document.activeElement === edge ) {
						e.preventDefault();
						( e.shiftKey ? all[ all.length - 1 ] : all[ 0 ] ).focus();
					}
				}
			} );
		}

		message( text ) {
			this.view.textContent = '';
			const p = make( 'p', 'hxa-pdf__msg', this.view );
			p.setAttribute( 'role', 'status' );
			p.textContent = text;
		}

		async open( full ) {
			if ( this.box ) {
				if ( full ) this.full( true );
				return;
			}
			this.build();
			if ( full ) this.full( true );
			const base = this.root.dataset.lib;
			try {
				this.lib = await lib( base, this.root.dataset.ver );
				this.doc = await this.lib.getDocument( { url: this.link.href, wasmUrl: base + 'wasm/', isEvalSupported: false, enableXfa: false } ).promise;
				const first = await this.doc.getPage( 1 );
				const size = first.getViewport( { scale: 1 } );
				this.total.textContent = this.text.of.replace( '%s', this.doc.numPages );
				this.input.max = this.doc.numPages;
				this.view.textContent = '';
				for ( let n = 1; n <= this.doc.numPages; n++ ) {
					const el = make( 'div', 'hxa-pdf__page', this.view );
					el.setAttribute( 'role', 'group' );
					el.setAttribute( 'aria-label', this.text.page + ' ' + n );
					this.pages.push( { n, el, w: size.width, h: size.height } );
				}
				this.seen = new IntersectionObserver( ( list ) => list.forEach( ( e ) => {
					const page = this.pages[ this.pages.findIndex( ( p ) => p.el === e.target ) ];
					page.near = e.isIntersecting;
					if ( page.near ) this.draw( page );
					else this.forget( page );
				} ), { root: 'full' === this.mode && ! this.box.classList.contains( 'is-full' ) ? null : this.view, rootMargin: '600px 0px' } );
				this.size();
				this.go( Number( this.root.dataset.start ) || 1, true );
				this.pages.forEach( ( p ) => this.seen.observe( p.el ) );
				this.view.addEventListener( 'scroll', () => this.where(), { passive: true } );
				if ( 'full' === this.mode ) addEventListener( 'scroll', () => this.where(), { passive: true } );
				let width = this.view.clientWidth;
				new ResizeObserver( () => {
					if ( Math.abs( this.view.clientWidth - width ) > 2 ) {
						width = this.view.clientWidth;
						this.size();
					}
				} ).observe( this.view );
			} catch ( e ) {
				this.message( e && 'PasswordException' === e.name ? this.text.secret : this.text.error );
				window.console.warn( 'HexaAddOns PDF:', e );
			}
		}

		/** Width of a page at zoom 1: the box, and in full screen a whole page at a time. */
		fit( page ) {
			const style = getComputedStyle( this.view );
			let w = this.view.clientWidth - parseFloat( style.paddingLeft ) * 2;
			if ( this.box.classList.contains( 'is-full' ) && w > 900 ) w = Math.min( w, 1100, Math.max( 700, ( this.view.clientHeight - 24 ) * page.w / page.h * 1.4 ) );
			return Math.max( 100, w );
		}

		size() {
			this.pages.forEach( ( p ) => {
				const w = this.fit( p ) * this.zoom;
				p.el.style.width = w + 'px';
				p.el.style.height = w * p.h / p.w + 'px';
				if ( p.done && Math.abs( p.done - w ) > 1 ) p.done = 0;
				if ( p.near ) this.draw( p );
			} );
			this.out.disabled = this.zoom <= 0.5;
			this.in.disabled = this.zoom >= 5;
		}

		scale( zoom ) {
			const v = this.view;
			const at = v.scrollHeight ? ( v.scrollTop + v.clientHeight / 2 ) / v.scrollHeight : 0;
			this.zoom = Math.min( 5, Math.max( 0.5, Math.abs( zoom - 1 ) < 0.05 ? 1 : zoom ) );
			this.size();
			v.scrollTop = at * v.scrollHeight - v.clientHeight / 2;
			v.scrollLeft = ( v.scrollWidth - v.clientWidth ) / 2;
		}

		async draw( p ) {
			const width = parseFloat( p.el.style.width );
			if ( p.done === width || p.busy ) {
				p.again = p.busy;
				return;
			}
			p.busy = true;
			try {
				const page = await this.doc.getPage( p.n );
				const one = page.getViewport( { scale: 1 } );
				if ( Math.abs( one.width / one.height - p.w / p.h ) > 0.001 ) {
					// Pages of different shapes: now the real one is known.
					p.w = one.width;
					p.h = one.height;
					p.el.style.width = this.fit( p ) * this.zoom + 'px';
					p.el.style.height = parseFloat( p.el.style.width ) * p.h / p.w + 'px';
				}
				const w = parseFloat( p.el.style.width );
				const scale = w / one.width;
				const viewport = page.getViewport( { scale } );
				// Phones refuse very large canvases.
				const dense = Math.min( window.devicePixelRatio || 1, 3, Math.sqrt( 12e6 / ( viewport.width * viewport.height ) ) );
				const canvas = document.createElement( 'canvas' );
				canvas.width = Math.floor( viewport.width * dense );
				canvas.height = Math.floor( viewport.height * dense );
				p.task = page.render( { canvas, viewport, transform: 1 === dense ? null : [ dense, 0, 0, dense, 0, 0 ] } );
				await p.task.promise;
				p.el.replaceChildren( canvas );
				p.done = w;
				const layer = make( 'div', 'hxa-pdf__txt', p.el );
				layer.style.setProperty( '--total-scale-factor', scale );
				layer.style.setProperty( '--scale-factor', scale );
				await new this.lib.TextLayer( { textContentSource: await page.getTextContent(), container: layer, viewport } ).render();
				( await page.getAnnotations() ).forEach( ( a ) => {
					if ( 'Link' !== a.subtype || ( ! a.url && ! a.dest ) ) return;
					if ( a.url && ! /^(https?|mailto|tel):/i.test( a.url ) ) return;
					const [ x1, y1 ] = viewport.convertToViewportPoint( a.rect[ 0 ], a.rect[ 1 ] );
					const [ x2, y2 ] = viewport.convertToViewportPoint( a.rect[ 2 ], a.rect[ 3 ] );
					const el = make( 'a', 'hxa-pdf__a', p.el );
					Object.assign( el.style, { left: Math.min( x1, x2 ) + 'px', top: Math.min( y1, y2 ) + 'px', width: Math.abs( x2 - x1 ) + 'px', height: Math.abs( y2 - y1 ) + 'px' } );
					el.setAttribute( 'aria-label', a.url || this.text.page );
					if ( a.url ) {
						el.href = a.url;
						el.target = '_blank';
						el.rel = 'noopener';
					} else {
						el.href = '#';
						el.addEventListener( 'click', async ( e ) => {
							e.preventDefault();
							const dest = 'string' === typeof a.dest ? await this.doc.getDestination( a.dest ) : a.dest;
							if ( dest && dest[ 0 ] ) this.go( 'object' === typeof dest[ 0 ] ? ( await this.doc.getPageIndex( dest[ 0 ] ) ) + 1 : dest[ 0 ] + 1 );
						} );
					}
				} );
			} catch ( e ) {
				if ( ! e || 'RenderingCancelledException' !== e.name ) window.console.warn( 'HexaAddOns PDF:', e );
			}
			p.busy = false;
			if ( p.again && p.near ) {
				p.again = false;
				this.draw( p );
			}
		}

		/** Long files: pages far away give their memory back. */
		forget( p ) {
			if ( p.busy && p.task ) p.task.cancel();
			p.el.textContent = '';
			p.done = 0;
		}

		go( n, first ) {
			if ( ! this.pages.length ) return;
			n = Math.min( this.pages.length, Math.max( 1, Math.round( n ) ) );
			const page = this.pages[ n - 1 ];
			const full = this.box.classList.contains( 'is-full' );
			this.show( n );
			if ( 'page' === this.mode ) {
				this.pages.forEach( ( p ) => ( p.el.hidden = p !== page ) );
				this.view.scrollTop = 0;
			} else if ( 'full' === this.mode && ! full ) {
				if ( ! first ) page.el.scrollIntoView( { block: 'start' } );
			} else {
				this.view.scrollTop = 1 === n ? 0 : page.el.offsetTop - 12;
			}
		}

		show( n ) {
			this.now = n;
			this.input.value = n;
			this.prev.disabled = n <= 1;
			this.next.disabled = n >= this.pages.length;
		}

		where() {
			if ( 'page' === this.mode ) return;
			const line = 'full' === this.mode && ! this.box.classList.contains( 'is-full' ) ? innerHeight / 3 : this.view.getBoundingClientRect().top + Math.min( 160, this.view.clientHeight / 3 );
			const page = this.pages.find( ( p ) => p.el.getBoundingClientRect().bottom > line ) || this.pages[ this.pages.length - 1 ];
			const end = this.view.scrollTop + this.view.clientHeight >= this.view.scrollHeight - 4 && this.view.scrollHeight > this.view.clientHeight + 4;
			const n = end ? this.pages.length : page.n;
			if ( n !== this.now && document.activeElement !== this.input ) this.show( n );
		}

		full( on ) {
			const box = this.box;
			const at = this.now;
			box.classList.toggle( 'is-full', on );
			document.documentElement.style.overflow = on ? 'hidden' : '';
			// Outside of containers with a transform or a clipped edge.
			if ( on ) {
				document.body.append( box );
				box.classList.add( 'hxa-pdf', 'hxa-pdf--' + this.mode );
				box.setAttribute( 'role', 'dialog' );
				box.setAttribute( 'aria-modal', 'true' );
			} else {
				this.root.prepend( box );
				box.classList.remove( 'hxa-pdf', 'hxa-pdf--' + this.mode );
				box.setAttribute( 'role', 'group' );
				box.removeAttribute( 'aria-modal' );
			}
			const name = on ? 'exit' : 'full';
			this.fullButton.querySelector( 'path' ).setAttribute( 'd', ICON[ name ] );
			this.fullButton.title = this.text[ name ];
			this.fullButton.setAttribute( 'aria-label', this.text[ name ] );
			if ( ! on && 'link' === this.mode ) {
				box.hidden = true;
				this.link.focus();
				return;
			}
			box.hidden = false;
			if ( this.pages.length ) {
				this.zoom = 1;
				this.size();
				this.go( at, true );
			}
			this.fullButton.focus( { preventScroll: true } );
		}
	}

	const near = 'IntersectionObserver' in window ? new IntersectionObserver( ( list ) => list.forEach( ( e ) => {
		if ( e.isIntersecting ) {
			near.unobserve( e.target );
			e.target.hxaViewer.open();
		}
	} ), { rootMargin: '300px' } ) : null;

	function start( root ) {
		if ( root.hxaViewer || root.classList.contains( 'hxb-preview' ) ) return;
		const v = ( root.hxaViewer = new Viewer( root ) );
		if ( 'link' === v.mode || 'click' === root.dataset.load ) {
			v.link.addEventListener( 'click', ( e ) => {
				if ( e.ctrlKey || e.metaKey || e.shiftKey || ( v.box && 'link' !== v.mode ) ) return;
				e.preventDefault();
				v.open( 'link' === v.mode );
			} );
		} else if ( near ) {
			near.observe( root );
		}
	}

	const all = () => document.querySelectorAll( '[data-hxa-pdf]' ).forEach( start );
	if ( 'loading' === document.readyState ) document.addEventListener( 'DOMContentLoaded', all );
	else all();
	document.addEventListener( 'hxa:loop', all );
}() );
