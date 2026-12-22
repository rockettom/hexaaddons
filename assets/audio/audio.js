/* HexaAddOns - audio player: own controls for the player of the browser. */
( function () {
	'use strict';
	if ( window.hxaAudio ) return;
	window.hxaAudio = true;
	const ICON = {
		play: 'M7 4.5l13 7.5-13 7.5z', pause: 'M6 4.5h4.2v15H6zM13.8 4.5H18v15h-4.2z',
		on: 'M4 9v6h4l5 4.5v-15L8 9zM15.5 8.2a5 5 0 0 1 0 7.6l1.2 1.5a7 7 0 0 0 0-10.6z', off: 'M4 9v6h4l5 4.5v-15L8 9zM20.6 9.4l-1.3-1.3-2 2-2-2L14 9.4l2 2.1-2 2 1.3 1.3 2-2 2 2 1.3-1.3-2-2z',
		save: 'M11 4h2v8l3-3 1.4 1.4L12 15.8l-5.4-5.4L8 9l3 3zM5 18h14v2H5z',
	};
	const SPEEDS = [ 1, 1.25, 1.5, 1.75, 2, 0.75 ];
	const svg = ( d ) => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="' + d + '"/></svg>';
	const skip = ( n, d ) => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="' + d + '"/><text x="12" y="15.6">' + n + '</text></svg>';
	const clock = ( s ) => {
		s = Math.max( 0, Math.floor( s || 0 ) );
		const two = ( n ) => String( n ).padStart( 2, '0' );
		return s >= 3600 ? Math.floor( s / 3600 ) + ':' + two( Math.floor( s / 60 ) % 60 ) + ':' + two( s % 60 ) : Math.floor( s / 60 ) + ':' + two( s % 60 );
	};
	const players = [];

	function start( box ) {
		if ( box.classList.contains( 'is-ready' ) ) return;
		const audio = box.querySelector( 'audio' );
		const text = JSON.parse( box.dataset.text );
		const links = [ ...box.querySelectorAll( '.hxa-au__item a' ) ];
		const title = box.querySelector( '.hxa-au__title' );
		const sub = box.querySelector( '.hxa-au__sub' );
		const cover = box.querySelector( '.hxa-au__cover' );
		const keep = 'keep' in box.dataset;
		let at = 0;
		let known = audio.dataset.len || ( links[ 0 ] && links[ 0 ].querySelector( '.hxa-au__len' ) || {} ).textContent || '';
		let drag = false;
		let saved = 0;

		const ctl = document.createElement( 'div' );
		ctl.className = 'hxa-au__ctl';
		const button = ( kind, label, html, act ) => {
			const b = document.createElement( 'button' );
			b.type = 'button';
			b.className = 'hxa-au__btn hxa-au__btn--' + kind;
			b.setAttribute( 'aria-label', label );
			b.title = label;
			b.innerHTML = html;
			b.addEventListener( 'click', act );
			ctl.append( b );
			return b;
		};
		const play = button( 'play', text.play, svg( ICON.play ), () => ( audio.paused ? run() : audio.pause() ) );
		button( 'skip', text.back, skip( 15, 'M8 3L4.5 6 8 9M4.8 6H12a7.5 7.5 0 1 1-7.5 7.5' ), () => move( -15 ) );
		button( 'skip', text.ahead, skip( 30, 'M16 3l3.5 3L16 9M19.2 6H12a7.5 7.5 0 1 0 7.5 7.5' ), () => move( 30 ) );
		const line = document.createElement( 'span' );
		line.className = 'hxa-au__line';
		line.innerHTML = '<span>0:00</span><input class="hxa-au__seek" type="range" min="0" max="1000" value="0" step="1"><span></span>';
		ctl.append( line );
		const [ past, seek, full ] = line.children;
		seek.setAttribute( 'aria-label', text.seek );
		full.textContent = known || '-:--';
		const speed = button( 'speed', text.speed, '1x', () => {
			const next = SPEEDS[ ( SPEEDS.indexOf( audio.playbackRate ) + 1 ) % SPEEDS.length ];
			audio.playbackRate = audio.defaultPlaybackRate = next;
			speed.textContent = next + 'x';
			speed.setAttribute( 'aria-label', text.speed + ' ' + next + 'x' );
		} );
		const sound = button( 'sound', text.mute, svg( ICON.on ), () => {
			audio.muted = ! audio.muted;
			sound.innerHTML = svg( audio.muted ? ICON.off : ICON.on );
			sound.setAttribute( 'aria-pressed', String( audio.muted ) );
		} );
		if ( 'save' in box.dataset ) {
			button( 'save', text.save, svg( ICON.save ), () => {
				const a = document.createElement( 'a' );
				a.href = audio.src;
				a.download = '';
				a.target = '_blank';
				a.rel = 'noopener';
				a.click();
			} );
		}
		const msg = document.createElement( 'p' );
		msg.className = 'hxa-au__msg';
		msg.setAttribute( 'role', 'status' );
		ctl.append( msg );
		audio.after( ctl );
		audio.controls = false;
		box.classList.add( 'is-ready' );
		players.push( audio );

		const key = () => 'hxa-au-' + audio.src;
		const read = () => {
			try {
				return keep ? Number( localStorage.getItem( key() ) ) || 0 : 0;
			} catch ( e ) {
				return 0;
			}
		};
		const write = ( s ) => {
			if ( ! keep ) return;
			try {
				if ( s > 10 ) localStorage.setItem( key(), String( Math.floor( s ) ) );
				else localStorage.removeItem( key() );
			} catch ( e ) {}
		};
		const draw = () => {
			const total = Number.isFinite( audio.duration ) ? audio.duration : 0;
			const now = drag && total ? seek.value / 1000 * total : audio.currentTime || saved;
			past.textContent = clock( now );
			full.textContent = total ? clock( total ) : known || '-:--';
			if ( ! drag ) seek.value = total ? Math.round( now / total * 1000 ) : 0;
			seek.style.setProperty( '--p', seek.value / 10 + '%' );
			seek.setAttribute( 'aria-valuetext', past.textContent + ' / ' + full.textContent );
		};
		const run = () => {
			msg.textContent = '';
			audio.play().catch( ( e ) => {
				if ( 'AbortError' !== e.name ) msg.textContent = text.error;
			} );
		};
		const move = ( s ) => {
			if ( audio.readyState ) audio.currentTime = Math.min( Math.max( 0, audio.currentTime + s ), audio.duration || 1e9 );
			else saved = Math.max( 0, saved + s );
			draw();
		};
		const pick = ( n, go ) => {
			if ( ! links[ n ] ) return;
			write( audio.currentTime );
			at = n;
			links.forEach( ( l, i ) => {
				l.parentElement.classList.toggle( 'is-now', i === n );
				if ( i === n ) l.setAttribute( 'aria-current', 'true' );
				else l.removeAttribute( 'aria-current' );
			} );
			const l = links[ n ];
			const more = l.querySelector( '.hxa-au__more' );
			known = ( l.querySelector( '.hxa-au__len' ) || {} ).textContent || '';
			title.textContent = l.querySelector( '.hxa-au__name' ).textContent;
			if ( sub && ! sub.dataset.fixed && more ) sub.textContent = more.textContent;
			if ( cover && l.dataset.image ) cover.src = l.dataset.image;
			audio.src = l.href;
			audio.playbackRate = audio.defaultPlaybackRate;
			saved = read();
			draw();
			if ( go ) run();
		};
		if ( sub && links[ 0 ] && sub.textContent !== ( links[ 0 ].querySelector( '.hxa-au__more' ) || {} ).textContent ) sub.dataset.fixed = '1';
		links.forEach( ( l, i ) => l.addEventListener( 'click', ( e ) => {
			if ( e.ctrlKey || e.metaKey || e.shiftKey ) return;
			e.preventDefault();
			if ( i === at && audio.src === l.href ) audio.paused ? run() : audio.pause();
			else pick( i, true );
		} ) );

		audio.addEventListener( 'loadedmetadata', () => {
			if ( saved && saved < audio.duration - 5 ) audio.currentTime = saved;
			saved = 0;
			draw();
		} );
		audio.addEventListener( 'timeupdate', draw );
		audio.addEventListener( 'play', () => {
			players.forEach( ( p ) => p !== audio && p.pause() );
			if ( 'mediaSession' in navigator && window.MediaMetadata ) {
				navigator.mediaSession.metadata = new MediaMetadata( { title: title.textContent, artist: sub ? sub.textContent : '', artwork: cover ? [ { src: cover.currentSrc || cover.src } ] : [] } );
				navigator.mediaSession.setActionHandler( 'seekbackward', () => move( -15 ) );
				navigator.mediaSession.setActionHandler( 'seekforward', () => move( 30 ) );
				navigator.mediaSession.setActionHandler( 'nexttrack', links[ at + 1 ] ? () => pick( at + 1, true ) : null );
				navigator.mediaSession.setActionHandler( 'previoustrack', links[ at - 1 ] ? () => pick( at - 1, true ) : null );
			}
		} );
		const state = () => {
			play.innerHTML = svg( audio.paused ? ICON.play : ICON.pause );
			play.setAttribute( 'aria-label', audio.paused ? text.play : text.pause );
			play.title = audio.paused ? text.play : text.pause;
			box.classList.toggle( 'is-playing', ! audio.paused );
		};
		audio.addEventListener( 'play', state );
		audio.addEventListener( 'pause', () => { state(); if ( ! audio.ended ) write( audio.currentTime ); } );
		audio.addEventListener( 'ended', () => { write( 0 ); if ( links[ at + 1 ] ) pick( at + 1, true ); } );
		audio.addEventListener( 'error', () => { if ( audio.error ) msg.textContent = text.error; } );
		addEventListener( 'pagehide', () => { if ( ! audio.paused ) write( audio.currentTime ); } );
		seek.addEventListener( 'input', () => { drag = true; draw(); } );
		seek.addEventListener( 'change', () => {
			drag = false;
			if ( Number.isFinite( audio.duration ) ) audio.currentTime = seek.value / 1000 * audio.duration;
			draw();
		} );
		saved = read();
		draw();
	}

	const all = () => document.querySelectorAll( '[data-hxa-au]' ).forEach( start );
	if ( 'loading' === document.readyState ) document.addEventListener( 'DOMContentLoaded', all );
	else all();
	document.addEventListener( 'hxa:loop', all );
}() );
