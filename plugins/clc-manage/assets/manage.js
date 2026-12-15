/* CLC Manage: small helpers for the Manage area's forms. */
( function () {
	'use strict';

	// Devotions: the church-year day follows the date until it is changed by hand.
	var day = document.querySelector( '[data-clc-daymap]' );
	var date = document.getElementById( 'clc-m-date' );
	if ( day && date ) {
		var map = {};
		try { map = JSON.parse( day.getAttribute( 'data-clc-daymap' ) ) || {}; } catch ( e ) {}
		var touched = false;
		day.addEventListener( 'change', function () { touched = true; } );
		date.addEventListener( 'change', function () {
			if ( ! touched && map[ date.value ] ) { day.value = String( map[ date.value ] ); }
		} );
	}

	// Posts: the issue fields only for The Concordia Lutheran.
	var cl = document.querySelector( '[data-clc-cl]' );
	var section = document.getElementById( 'clc-m-section' );
	if ( cl && section ) {
		var showCl = function () { cl.hidden = section.value !== cl.getAttribute( 'data-clc-cl' ); };
		section.addEventListener( 'change', showCl );
		showCl();
	}

	// Publish button: "Publish now" or "Schedule for its date".
	var pub = document.querySelector( '[data-clc-publish]' );
	if ( pub && date ) {
		var time = document.getElementById( 'clc-m-time' );
		var label = function () {
			var when = new Date( date.value + 'T' + ( time && time.value ? time.value : '00:01' ) );
			pub.textContent = ! isNaN( when ) && when > new Date() ? pub.getAttribute( 'data-later' ) : pub.getAttribute( 'data-now' );
		};
		date.addEventListener( 'change', label );
		if ( time ) { time.addEventListener( 'change', label ); }
		label();
	}

	// "Are you sure?" on buttons that take something off the site.
	document.querySelectorAll( '[data-clc-confirm]' ).forEach( function ( btn ) {
		btn.addEventListener( 'click', function ( e ) {
			if ( ! window.confirm( btn.getAttribute( 'data-clc-confirm' ) ) ) { e.preventDefault(); }
		} );
	} );

	// Another file row.
	var add = document.querySelector( '[data-clc-addrow]' );
	var rows = document.querySelector( '.clc-m-linkrows' );
	var tpl = document.querySelector( '.clc-m-linkrow-template' );
	if ( add && rows && tpl ) {
		add.addEventListener( 'click', function () {
			var n = 0;
			rows.querySelectorAll( '.clc-m-linkrow' ).forEach( function ( r ) { n = Math.max( n, parseInt( r.getAttribute( 'data-row' ), 10 ) + 1 ); } );
			if ( n >= 20 ) { return; }
			var html = tpl.innerHTML.split( '__N__' ).join( String( n ) );
			rows.insertAdjacentHTML( 'beforeend', html );
			var first = rows.lastElementChild && rows.lastElementChild.querySelector( 'input' );
			if ( first ) { first.focus(); }
		} );
	}

	// Copy a file's link.
	document.querySelectorAll( '[data-clc-copy]' ).forEach( function ( btn ) {
		btn.addEventListener( 'click', function () {
			var text = btn.getAttribute( 'data-clc-copy' );
			var done = function () {
				var was = btn.textContent;
				btn.textContent = 'Copied';
				setTimeout( function () { btn.textContent = was; }, 1800 );
			};
			if ( navigator.clipboard && window.isSecureContext ) {
				navigator.clipboard.writeText( text ).then( done );
			} else {
				var box = btn.parentNode.querySelector( '.clc-m-link-box' );
				if ( box ) { box.select(); document.execCommand( 'copy' ); done(); }
			}
		} );
	} );

	// A pressed button sends the form once.
	document.querySelectorAll( '.clc-m-form' ).forEach( function ( form ) {
		form.addEventListener( 'submit', function () {
			setTimeout( function () {
				form.querySelectorAll( 'button[type="submit"]' ).forEach( function ( b ) { b.disabled = true; } );
			}, 0 );
		} );
	} );
} )();
