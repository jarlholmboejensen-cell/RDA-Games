/**
 * Discover grid filtering: type tabs, year and search in the FILTER panel.
 */
( function () {
	'use strict';

	const grid = document.querySelector( '[data-grid]' );
	if ( ! grid ) return;

	const cards = Array.from( grid.querySelectorAll( '.card' ) );
	const tabs = Array.from( document.querySelectorAll( '.filterbar__tab' ) );
	const toggle = document.querySelector( '.filterbar__toggle' );
	const panel = document.getElementById( 'rda-filter-panel' );
	const yearSel = document.getElementById( 'rda-year' );
	const search = document.getElementById( 'rda-search' );
	const empty = document.querySelector( '[data-empty]' );

	const state = { type: 'all', year: 'all', q: '' };

	// Broken thumbnails fall back to the grey placeholder.
	grid.querySelectorAll( '.card__media img' ).forEach( ( img ) => {
		const hide = () => ( img.style.visibility = 'hidden' );
		if ( img.complete && img.naturalWidth === 0 ) hide();
		else img.addEventListener( 'error', hide );
	} );

	function apply() {
		let shown = 0;
		cards.forEach( ( card ) => {
			const types = ( card.dataset.types || '' ).split( ' ' );
			const ok =
				( state.type === 'all' || types.includes( state.type ) ) &&
				( state.year === 'all' || card.dataset.year === state.year ) &&
				( ! state.q || ( card.dataset.search || '' ).includes( state.q ) );
			card.hidden = ! ok;
			if ( ok ) shown++;
		} );
		if ( empty ) empty.hidden = shown > 0;
	}

	tabs.forEach( ( tab ) => {
		tab.addEventListener( 'click', () => {
			state.type = tab.dataset.type;
			tabs.forEach( ( t ) => {
				const on = t === tab;
				t.classList.toggle( 'is-active', on );
				t.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
			} );
			apply();
		} );
	} );

	if ( toggle && panel ) {
		toggle.addEventListener( 'click', () => {
			const open = panel.hidden;
			panel.hidden = ! open;
			toggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			if ( open && yearSel ) yearSel.focus();
		} );
		document.addEventListener( 'click', ( e ) => {
			if ( ! panel.hidden && ! e.target.closest( '.filterbar__more' ) ) {
				panel.hidden = true;
				toggle.setAttribute( 'aria-expanded', 'false' );
			}
		} );
		document.addEventListener( 'keydown', ( e ) => {
			if ( e.key === 'Escape' && ! panel.hidden ) {
				panel.hidden = true;
				toggle.setAttribute( 'aria-expanded', 'false' );
				toggle.focus();
			}
		} );
	}

	if ( yearSel ) {
		yearSel.addEventListener( 'change', () => {
			state.year = yearSel.value;
			apply();
		} );
	}
	if ( search ) {
		search.addEventListener( 'input', () => {
			state.q = search.value.trim().toLowerCase();
			apply();
		} );
	}
} )();
