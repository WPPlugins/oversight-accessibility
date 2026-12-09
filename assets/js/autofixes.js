/**
 * Oversight Accessibility — automated DOM safe fixes.
 *
 * Runs conservative, low-risk fixes in the browser. Each is guarded by a
 * server-side toggle. Fixes never overwrite author-provided values; they only
 * fill in what is clearly missing.
 *
 * © Oversight — assistive only; does not replace real remediation.
 */
( function () {
	'use strict';

	var cfg = window.OversightA11yFixes || {};
	var fixes = cfg.fixes || {};
	var t = cfg.i18n || {};

	function run() {
		if ( fixes.ariaLandmarks ) { addLandmarks(); }
		if ( fixes.newWindowWarning ) { warnNewWindows(); }
		if ( fixes.labelUnlabeled ) { labelControls(); }
		if ( fixes.associateLabels ) { associateLabels(); }
		if ( fixes.guessImageAlt ) { fillImageAlt(); }
	}

	/**
	 * Add ARIA landmark roles to obvious structural elements missing them.
	 * Only sets a role when the element has none.
	 */
	function addLandmarks() {
		setRoleIfMissing( 'header', 'banner', true );
		setRoleIfMissing( 'nav', 'navigation', false );
		setRoleIfMissing( 'main', 'main', false );
		setRoleIfMissing( 'footer', 'contentinfo', true );

		// If there is no <main> at all, tag the most likely content wrapper.
		if ( ! document.querySelector( 'main, [role="main"]' ) ) {
			var candidate = document.querySelector( '#content, #main, .site-content, .content-area' );
			if ( candidate ) { candidate.setAttribute( 'role', 'main' ); }
		}
	}

	function setRoleIfMissing( selector, role, topLevelOnly ) {
		var nodes = document.querySelectorAll( selector );
		nodes.forEach( function ( node ) {
			if ( node.getAttribute( 'role' ) ) { return; }
			// For banner/contentinfo, only apply to a top-level (page-level) element.
			if ( topLevelOnly && node.closest( 'article, section, aside, main' ) ) { return; }
			node.setAttribute( 'role', role );
		} );
	}

	/**
	 * Append a screen-reader note to links that open a new window/tab.
	 */
	function warnNewWindows() {
		var links = document.querySelectorAll( 'a[target="_blank"]' );
		links.forEach( function ( a ) {
			// Add rel security if missing.
			if ( ! /noopener/.test( a.rel ) ) {
				a.rel = ( a.rel ? a.rel + ' ' : '' ) + 'noopener noreferrer';
			}
			if ( a.getAttribute( 'data-oa-newwin' ) ) { return; }
			a.setAttribute( 'data-oa-newwin', '1' );
			var note = document.createElement( 'span' );
			note.className = 'oa-sr-only';
			note.textContent = ' ' + ( t.newWindow || '(opens in a new window)' );
			note.style.cssText = 'position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap;';
			a.appendChild( note );
		} );
	}

	/**
	 * Give unlabeled form controls an accessible name from nearby hints.
	 */
	function labelControls() {
		var controls = document.querySelectorAll( 'input:not([type="hidden"]), select, textarea' );
		controls.forEach( function ( ctrl ) {
			if ( hasAccessibleName( ctrl ) ) { return; }
			var name = ctrl.getAttribute( 'placeholder' ) ||
				ctrl.getAttribute( 'name' ) ||
				( ctrl.type === 'search' ? ( t.search || 'Search' ) : '' ) ||
				ctrl.type;
			if ( name ) {
				ctrl.setAttribute( 'aria-label', humanize( name ) );
			}
		} );
	}

	function hasAccessibleName( ctrl ) {
		if ( ctrl.getAttribute( 'aria-label' ) || ctrl.getAttribute( 'aria-labelledby' ) || ctrl.getAttribute( 'title' ) ) {
			return true;
		}
		if ( ctrl.id && document.querySelector( 'label[for="' + cssEscape( ctrl.id ) + '"]' ) ) {
			return true;
		}
		return !! ctrl.closest( 'label' );
	}

	/**
	 * Wire up <label> elements that reference an input by proximity but lack a
	 * for/id association.
	 */
	function associateLabels() {
		var labels = document.querySelectorAll( 'label:not([for])' );
		labels.forEach( function ( label ) {
			if ( label.querySelector( 'input, select, textarea' ) ) { return; } // wrapping label already works
			var control = label.nextElementSibling;
			if ( control && /^(INPUT|SELECT|TEXTAREA)$/.test( control.tagName ) ) {
				if ( ! control.id ) {
					control.id = 'oa-ctrl-' + Math.random().toString( 36 ).slice( 2, 9 );
				}
				label.setAttribute( 'for', control.id );
			}
		} );
	}

	/**
	 * Last-resort: fill empty alt attributes with a cleaned file name.
	 * Off by default — machine guesses are usually poor descriptions.
	 */
	function fillImageAlt() {
		var imgs = document.querySelectorAll( 'img:not([alt])' );
		imgs.forEach( function ( img ) {
			var src = img.getAttribute( 'src' ) || '';
			var file = src.split( '/' ).pop().split( '?' )[ 0 ].replace( /\.[a-z0-9]+$/i, '' );
			img.setAttribute( 'alt', humanize( file ) );
		} );
	}

	// --- helpers -----------------------------------------------------------
	function humanize( str ) {
		return String( str ).replace( /[-_]+/g, ' ' ).trim();
	}
	function cssEscape( s ) {
		return ( window.CSS && CSS.escape ) ? CSS.escape( s ) : s.replace( /"/g, '\\"' );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', run );
	} else {
		run();
	}
} )();
