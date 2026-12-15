/**
 * CLC Access: filter the "pick people" list as a name is typed. Without it the Filter button still works.
 * Ticked people stay shown, so nobody is added by surprise.
 */
( function () {
	var root = document.getElementById( 'clc-acc-pick' );
	if ( ! root ) {
		return;
	}
	var q = root.querySelector( '#clc-acc-filter' );
	var none = root.querySelector( '.clc-acc-none' );
	var picks = root.querySelectorAll( '.clc-acc-pick' );
	if ( ! q || ! picks.length ) {
		return;
	}
	function apply() {
		var v = q.value.trim().toLowerCase();
		var shown = 0;
		picks.forEach( function ( label ) {
			var box = label.querySelector( 'input' );
			var hit = ! v || label.getAttribute( 'data-clc-text' ).indexOf( v ) !== -1;
			label.parentNode.hidden = ! hit && ! box.checked;
			if ( ! label.parentNode.hidden ) {
				shown++;
			}
		} );
		if ( none ) {
			none.hidden = shown > 0;
		}
	}
	q.addEventListener( 'input', apply );
	// The list came unfiltered from the server: filter here instead of loading the page again.
	if ( '' === q.defaultValue ) {
		q.form.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			apply();
		} );
	}
} )();
