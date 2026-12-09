/**
 * Oversight Accessibility — Image Alt Manager admin.
 *
 * Inline save of a single image's alt text via the plugin REST API, plus
 * client-side tab filtering (missing/done) and live counters in the by-page
 * view.
 *
 * © Oversight
 */
( function () {
	'use strict';

	var cfg = window.OversightA11yAlts || {};
	var t = cfg.i18n || {};

	document.addEventListener( 'DOMContentLoaded', function () {
		bindSaves();
		bindTabs();
		applyFilter( currentTab() );
	} );

	// --- saving ------------------------------------------------------------
	function bindSaves() {
		var cards = document.querySelectorAll( '.oa-alt-card[data-id]' );
		Array.prototype.forEach.call( cards, function ( card ) {
			var btn = card.querySelector( '.oa-alt-save' );
			var input = card.querySelector( '.oa-alt-input' );
			if ( btn ) {
				btn.addEventListener( 'click', function () {
					saveCard( card );
				} );
			}
			if ( input ) {
				input.addEventListener( 'keydown', function ( e ) {
					if ( 'Enter' === e.key ) {
						e.preventDefault();
						saveCard( card );
					}
				} );
			}
		} );
	}

	function saveCard( card ) {
		var id = parseInt( card.getAttribute( 'data-id' ), 10 );
		var input = card.querySelector( '.oa-alt-input' );
		var btn = card.querySelector( '.oa-alt-save' );
		var msg = card.querySelector( '.oa-alt-msg' );
		if ( ! id || ! input ) {
			return;
		}

		var alt = input.value;
		if ( btn ) {
			btn.disabled = true;
		}
		if ( msg ) {
			msg.textContent = '';
			msg.style.color = '';
		}

		fetch( cfg.restUrl, {
			method: 'POST',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': cfg.nonce
			},
			body: JSON.stringify( { attachment_id: id, alt: alt } )
		} ).then( function ( r ) {
			if ( ! r.ok ) {
				throw new Error( 'HTTP ' + r.status );
			}
			return r.json();
		} ).then( function ( data ) {
			applyState( card, !! data.has_alt );
			if ( msg ) {
				msg.textContent = t.saved || 'Saved ✓';
				msg.style.color = '#007017';
				setTimeout( function () {
					msg.textContent = '';
				}, 2000 );
			}
			if ( btn ) {
				btn.disabled = false;
			}
			refreshCounts();
			applyFilter( currentTab() );
		} ).catch( function () {
			if ( msg ) {
				msg.textContent = t.error || 'Save failed.';
				msg.style.color = '#b32d2e';
			}
			if ( btn ) {
				btn.disabled = false;
			}
		} );
	}

	function applyState( card, hasAlt ) {
		var chip = card.querySelector( '.oa-status' );
		card.setAttribute( 'data-state', hasAlt ? 'done' : 'missing' );
		if ( chip ) {
			chip.classList.remove( 'oa-status-open', 'oa-status-resolved' );
			chip.classList.add( hasAlt ? 'oa-status-resolved' : 'oa-status-open' );
			chip.textContent = hasAlt ? ( t.done || 'Has description' ) : ( t.missing || 'Missing' );
		}
	}

	// --- tabs / filtering (by-page view) -----------------------------------
	function bindTabs() {
		var tabs = document.querySelectorAll( '.oa-alt-tabs[data-scope="pages"] .oa-alt-tab' );
		Array.prototype.forEach.call( tabs, function ( tab ) {
			tab.addEventListener( 'click', function () {
				Array.prototype.forEach.call( tabs, function ( x ) {
					x.classList.remove( 'active' );
				} );
				tab.classList.add( 'active' );
				applyFilter( tab.getAttribute( 'data-tab' ) );
			} );
		} );
		refreshCounts();
	}

	function currentTab() {
		var active = document.querySelector( '.oa-alt-tabs[data-scope="pages"] .oa-alt-tab.active' );
		return active ? active.getAttribute( 'data-tab' ) : null;
	}

	function applyFilter( tab ) {
		// Only the by-page view filters client-side.
		if ( ! tab ) {
			return;
		}
		var cards = document.querySelectorAll( '.oa-alt-group .oa-alt-card' );
		Array.prototype.forEach.call( cards, function ( card ) {
			var show = card.getAttribute( 'data-state' ) === tab;
			card.style.display = show ? '' : 'none';
		} );

		// Hide any post group that has no visible cards.
		var groups = document.querySelectorAll( '.oa-alt-group' );
		Array.prototype.forEach.call( groups, function ( group ) {
			var visible = group.querySelectorAll( '.oa-alt-card' );
			var any = false;
			Array.prototype.forEach.call( visible, function ( card ) {
				if ( '' === card.style.display ) {
					any = true;
				}
			} );
			group.classList.toggle( 'oa-alt-hidden', ! any );
		} );
	}

	function refreshCounts() {
		var scope = document.querySelector( '.oa-alt-tabs[data-scope="pages"]' );
		if ( ! scope ) {
			return;
		}
		var missing = 0;
		var done = 0;
		var cards = document.querySelectorAll( '.oa-alt-group .oa-alt-card' );
		Array.prototype.forEach.call( cards, function ( card ) {
			if ( 'done' === card.getAttribute( 'data-state' ) ) {
				done++;
			} else {
				missing++;
			}
		} );
		var mEl = scope.querySelector( '.oa-alt-count[data-count="missing"]' );
		var dEl = scope.querySelector( '.oa-alt-count[data-count="done"]' );
		if ( mEl ) {
			mEl.textContent = String( missing );
		}
		if ( dEl ) {
			dEl.textContent = String( done );
		}
	}
} )();
