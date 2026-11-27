/**
 * Rotating sphere of project thumbnails.
 *
 * Each thumbnail sits on a point of a sphere (Fibonacci distribution) and is
 * drawn as a flat billboard facing the viewer. Items on the far side go behind
 * the yellow disc. Hover (or first tap on touch) enlarges an item and pauses the
 * rotation; click opens the project. Drag to spin.
 */
( function () {
	'use strict';

	const root = document.querySelector( '[data-sphere]' );
	if ( ! root ) return;

	const items = Array.from( root.querySelectorAll( '.sphere__item' ) );
	const n = items.length;
	if ( ! n ) return;

	const reduceMotion = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	const AUTO_SPEED = reduceMotion ? 0 : 0.0016; // radians per frame (~60fps)
	const DISC_Z = 500; // z-index of the yellow disc (see style.css)

	// Fibonacci sphere: even spread for any number of items.
	const golden = Math.PI * ( 3 - Math.sqrt( 5 ) );
	const points = items.map( ( _, i ) => {
		const y = 1 - ( ( i + 0.5 ) / n ) * 2;
		const r = Math.sqrt( 1 - y * y );
		const t = golden * i;
		return [ Math.cos( t ) * r, y, Math.sin( t ) * r ];
	} );

	let size = 0;
	let radius = 0;
	let itemW = 0;
	let yaw = 0;
	let pitch = -0.32;
	let velYaw = AUTO_SPEED;
	let velPitch = 0;
	let active = null;
	let visible = true;
	let raf = 0;

	function measure() {
		size = root.clientWidth;
		const discR = size * 0.27;
		radius = discR * 1.36;
		// Item width so the front half is full but not overlapping much.
		const spacing = radius * Math.sqrt( ( 4 * Math.PI ) / n );
		itemW = Math.max( 30, Math.min( size * 0.14, spacing * 0.62 ) );
		root.style.setProperty( '--item-w', itemW.toFixed( 1 ) + 'px' );
	}

	function render() {
		const cy = Math.cos( yaw ), sy = Math.sin( yaw );
		const cp = Math.cos( pitch ), sp = Math.sin( pitch );
		const focal = radius * 3.2;

		for ( let i = 0; i < n; i++ ) {
			const [ px, py, pz ] = points[ i ];
			// Rotate around Y (yaw) then X (pitch).
			const x1 = px * cy + pz * sy;
			const z1 = -px * sy + pz * cy;
			const y2 = py * cp - z1 * sp;
			const z2 = py * sp + z1 * cp; // +z = towards the viewer

			const persp = focal / ( focal - z2 * radius );
			const scale = persp * ( 0.6 + 0.4 * ( z2 + 1 ) / 2 );
			const x = x1 * radius * persp;
			const y = y2 * radius * persp;

			const el = items[ i ];
			el.style.transform =
				`translate3d(${ ( x - itemW / 2 ).toFixed( 2 ) }px, ${ ( y - itemW * 0.375 ).toFixed( 2 ) }px, 0) scale(${ scale.toFixed( 3 ) })`;

			// In front of the disc when facing us, behind it otherwise.
			const z = Math.round( z2 * 400 );
			el.style.zIndex = String( z >= 0 ? DISC_Z + 1 + z : DISC_Z - 1 + z );
			el.classList.toggle( 'is-back', z2 < 0 );
			// Hidden items should not be clickable/focusable targets.
			el.tabIndex = z2 < -0.2 ? -1 : 0;
		}
	}

	function tick() {
		raf = 0;
		if ( ! visible ) return;
		if ( ! active && ! dragging ) {
			yaw += velYaw;
			pitch += velPitch;
			// Ease back to cruising speed after a fling.
			velYaw += ( AUTO_SPEED - velYaw ) * 0.03;
			velPitch *= 0.92;
			pitch = Math.max( -1.1, Math.min( 1.1, pitch ) );
		}
		render();
		raf = requestAnimationFrame( tick );
	}
	function start() {
		if ( ! raf ) raf = requestAnimationFrame( tick );
	}

	// ---- Hover / focus / touch ----
	function activate( el ) {
		if ( active === el ) return;
		if ( active ) active.classList.remove( 'is-active' );
		active = el;
		if ( el ) el.classList.add( 'is-active' );
	}

	items.forEach( ( el ) => {
		el.addEventListener( 'pointerenter', ( e ) => {
			if ( e.pointerType === 'mouse' && ! dragging ) activate( el );
		} );
		el.addEventListener( 'pointerleave', ( e ) => {
			if ( e.pointerType === 'mouse' && active === el ) activate( null );
		} );
		el.addEventListener( 'focus', () => activate( el ) );
		el.addEventListener( 'blur', () => {
			if ( active === el ) activate( null );
		} );
		el.addEventListener( 'click', ( e ) => {
			// Don't follow the link at the end of a drag.
			if ( moved ) {
				e.preventDefault();
				return;
			}
			// Touch: first tap enlarges, second tap opens.
			if ( lastPointerType !== 'mouse' && active !== el ) {
				e.preventDefault();
				activate( el );
			}
		} );
	} );

	// ---- Drag to spin ----
	let dragging = false;
	let moved = false;
	let lastX = 0, lastY = 0, lastT = 0;
	let lastPointerType = 'mouse';
	let pointerId = null;

	root.addEventListener( 'pointerdown', ( e ) => {
		lastPointerType = e.pointerType;
		if ( e.button !== 0 ) return;
		dragging = true;
		moved = false;
		pointerId = e.pointerId;
		lastX = e.clientX;
		lastY = e.clientY;
		lastT = performance.now();
	} );
	window.addEventListener( 'pointermove', ( e ) => {
		if ( ! dragging || e.pointerId !== pointerId ) return;
		const dx = e.clientX - lastX;
		const dy = e.clientY - lastY;
		if ( ! moved && Math.hypot( dx, dy ) < 6 ) return;
		if ( ! moved ) {
			moved = true;
			activate( null );
			root.classList.add( 'is-dragging' );
			try {
				root.setPointerCapture( pointerId );
			} catch ( err ) {}
		}
		const now = performance.now();
		const dt = Math.max( 1, now - lastT );
		const k = 1 / ( radius * 1.4 );
		yaw += dx * k;
		pitch = Math.max( -1.1, Math.min( 1.1, pitch - dy * k ) );
		velYaw = ( dx * k ) * ( 16 / dt );
		velPitch = -( dy * k ) * ( 16 / dt );
		lastX = e.clientX;
		lastY = e.clientY;
		lastT = now;
	} );
	function endDrag( e ) {
		if ( ! dragging || ( e && e.pointerId !== pointerId ) ) return;
		dragging = false;
		root.classList.remove( 'is-dragging' );
		// Let the click handler see `moved`, then reset.
		setTimeout( () => ( moved = false ), 0 );
	}
	window.addEventListener( 'pointerup', endDrag );
	window.addEventListener( 'pointercancel', endDrag );

	// Tap outside the items clears the enlarged one on touch.
	document.addEventListener( 'pointerdown', ( e ) => {
		if ( active && ! e.target.closest( '.sphere__item' ) && e.pointerType !== 'mouse' ) activate( null );
	} );

	// ---- Only animate while on screen ----
	if ( 'IntersectionObserver' in window ) {
		new IntersectionObserver( ( entries ) => {
			visible = entries[ 0 ].isIntersecting;
			if ( visible ) start();
		} ).observe( root );
	}
	document.addEventListener( 'visibilitychange', () => {
		visible = ! document.hidden;
		if ( visible ) start();
	} );

	let resizeTimer;
	window.addEventListener( 'resize', () => {
		clearTimeout( resizeTimer );
		resizeTimer = setTimeout( () => {
			measure();
			render();
		}, 100 );
	} );

	// Broken thumbnails: drop them from the sphere instead of showing an empty box.
	items.forEach( ( el ) => {
		const img = el.querySelector( 'img' );
		const hide = () => el.classList.add( 'is-broken' );
		if ( img.complete && img.naturalWidth === 0 ) hide();
		else img.addEventListener( 'error', hide );
	} );

	measure();
	render();
	root.classList.add( 'is-ready' );
	start();
} )();
