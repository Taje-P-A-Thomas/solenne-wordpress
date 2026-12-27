/* Solenne Atelier - mobile menu toggle */
( function () {
	var toggle = document.querySelector( '.sa-menu-toggle' );
	var nav = document.getElementById( 'sa-primary-nav' );
	if ( ! toggle || ! nav ) {
		return;
	}

	toggle.addEventListener( 'click', function () {
		var open = nav.classList.toggle( 'is-open' );
		toggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
	} );

	// Close the menu when a link is tapped (mobile).
	nav.addEventListener( 'click', function ( e ) {
		if ( e.target.tagName === 'A' && window.innerWidth <= 860 ) {
			nav.classList.remove( 'is-open' );
			toggle.setAttribute( 'aria-expanded', 'false' );
		}
	} );
} )();
