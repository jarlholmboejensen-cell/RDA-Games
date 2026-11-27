/**
 * Minimal lightbox for project images. Arrow keys step through images.
 */
( function () {
	'use strict';

	const media = document.querySelector( '[data-lightbox]' );
	if ( ! media ) return;

	const isImageUrl = ( href ) => /\.(jpe?g|png|gif|webp|avif)(\?.*)?$/i.test( href || '' );

	// Image links in order of appearance; images without a link use their own src.
	// Links to other pages are left alone.
	const entries = Array.from( media.querySelectorAll( 'img' ) ).map( ( img ) => {
		const a = img.closest( 'a' );
		if ( a && ! isImageUrl( a.href ) ) return null;
		return { img, trigger: a || img, src: a ? a.href : img.currentSrc || img.src };
	} ).filter( Boolean );

	let box = null;
	let index = 0;
	let returnFocus = null;

	function show( i ) {
		index = ( i + entries.length ) % entries.length;
		const img = box.querySelector( 'img' );
		img.src = entries[ index ].src;
		img.alt = entries[ index ].img.alt || '';
	}

	function open( i ) {
		returnFocus = document.activeElement;
		box = document.createElement( 'div' );
		box.className = 'lightbox';
		box.setAttribute( 'role', 'dialog' );
		box.setAttribute( 'aria-modal', 'true' );
		box.innerHTML = '<button type="button" class="lightbox__close">Close</button><img alt="">';
		box.addEventListener( 'click', close );
		document.body.appendChild( box );
		document.body.style.overflow = 'hidden';
		show( i );
		box.querySelector( '.lightbox__close' ).focus();
	}

	function close() {
		if ( ! box ) return;
		box.remove();
		box = null;
		document.body.style.overflow = '';
		if ( returnFocus ) returnFocus.focus();
	}

	entries.forEach( ( entry, i ) => {
		entry.trigger.style.cursor = 'zoom-in';
		entry.trigger.addEventListener( 'click', ( e ) => {
			e.preventDefault();
			open( i );
		} );
	} );

	document.addEventListener( 'keydown', ( e ) => {
		if ( ! box ) return;
		if ( e.key === 'Escape' ) close();
		if ( e.key === 'ArrowRight' ) show( index + 1 );
		if ( e.key === 'ArrowLeft' ) show( index - 1 );
	} );
} )();
