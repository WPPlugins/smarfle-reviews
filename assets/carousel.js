/* Smarfle reviews carousel: previous / next buttons for the swipeable row (the row works without this script). */
( function () {
	'use strict';
	function setup( box ) {
		var track = box.querySelector( '.smarfle-reviews__track' );
		var prev = box.querySelector( '.smarfle-reviews__prev' );
		var next = box.querySelector( '.smarfle-reviews__next' );
		if ( ! track || ! prev || ! next ) {
			return;
		}
		function step( dir ) {
			var card = track.querySelector( '.smarfle-review' );
			var by = card ? card.getBoundingClientRect().width + 16 : track.clientWidth;
			track.scrollBy( { left: dir * by, behavior: 'smooth' } );
		}
		function update() {
			prev.disabled = track.scrollLeft <= 2;
			next.disabled = track.scrollLeft + track.clientWidth >= track.scrollWidth - 2;
		}
		prev.addEventListener( 'click', function () {
			step( -1 );
		} );
		next.addEventListener( 'click', function () {
			step( 1 );
		} );
		track.addEventListener( 'scroll', update, { passive: true } );
		window.addEventListener( 'resize', update );
		update();
	}
	function init() {
		document.querySelectorAll( '.smarfle-reviews--carousel' ).forEach( setup );
	}
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
