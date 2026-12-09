/**
 * Oversight Accessibility — admin audit runner.
 *
 * Loads a same-origin page into a hidden iframe, runs axe-core against its
 * document (WCAG 2.0 A/AA rule set), renders a summary, and POSTs the result
 * to the REST endpoint for storage.
 *
 * © Oversight
 */
( function () {
	'use strict';

	var cfg = window.OversightA11yAudit || {};
	var t = cfg.i18n || {};

	var runBtn, urlInput, statusEl, resultsEl, frame;

	document.addEventListener( 'DOMContentLoaded', function () {
		runBtn = document.getElementById( 'oa-scan-run' );
		urlInput = document.getElementById( 'oa-scan-url' );
		statusEl = document.getElementById( 'oa-scan-status' );
		resultsEl = document.getElementById( 'oa-scan-results' );
		frame = document.getElementById( 'oa-scan-frame' );
		if ( runBtn ) {
			runBtn.addEventListener( 'click', startScan );
		}
	} );

	function startScan() {
		var url = ( urlInput.value || '' ).trim();
		if ( ! sameOrigin( url ) ) {
			setStatus( t.error || 'Scan failed.', true );
			resultsEl.innerHTML = '<p style="color:#b32d2e;">' + esc( t.sameOrigin || 'The URL must be on this site (same origin).' ) + '</p>';
			return;
		}
		runBtn.disabled = true;
		setStatus( t.scanning || 'Scanning…' );
		resultsEl.innerHTML = '';

		frame.onload = function () {
			runAxeInFrame( url );
		};
		// Cache-bust to force a fresh load + onload event.
		frame.src = url + ( url.indexOf( '?' ) === -1 ? '?' : '&' ) + 'oa_scan=' + Date.now();
	}

	function runAxeInFrame( url ) {
		var doc, win;
		try {
			win = frame.contentWindow;
			doc = frame.contentDocument || win.document;
		} catch ( e ) {
			finishError( t.crossOrigin || 'Could not access the page (cross-origin).' );
			return;
		}
		if ( ! doc || ! win ) {
			finishError( t.loadFailed || 'Could not load the page.' );
			return;
		}

		// axe must run INSIDE the iframe's own realm — a cross-frame document
		// fails axe's internal instanceof checks ("arguments are invalid").
		// So load axe into the iframe and use the iframe's axe instance.
		if ( win.axe && typeof win.axe.run === 'function' ) {
			doRunInFrame( win, doc, url );
			return;
		}

		if ( ! cfg.axeSrc ) {
			finishError( 'axe-core source not configured.' );
			return;
		}

		var script = doc.createElement( 'script' );
		script.src = cfg.axeSrc;
		script.onload = function () { doRunInFrame( win, doc, url ); };
		script.onerror = function () { finishError( 'axe-core failed to load in the page.' ); };
		( doc.head || doc.documentElement ).appendChild( script );
	}

	function doRunInFrame( win, doc, url ) {
		if ( ! win.axe || typeof win.axe.run !== 'function' ) {
			finishError( 'axe-core failed to initialize.' );
			return;
		}
		win.axe.run(
			doc,
			{ runOnly: { type: 'tag', values: [ 'wcag2a', 'wcag2aa' ] } },
			function ( err, results ) {
				if ( err ) {
					finishError( String( err && err.message ? err.message : err ) );
					return;
				}
				var title = '';
				try { title = doc.title || ''; } catch ( e2 ) {}
				renderResults( results );
				saveResults( url, title, results );
			}
		);
	}

	function renderResults( results ) {
		var v = results.violations || [];
		var counts = { critical: 0, serious: 0, moderate: 0, minor: 0 };
		v.forEach( function ( item ) {
			var imp = item.impact || 'minor';
			if ( counts[ imp ] === undefined ) { imp = 'minor'; }
			counts[ imp ]++;
		} );

		var html = '<div class="oa-scan-summary">' +
			metric( v.length, t.violations || 'Violations' ) +
			metric( counts.critical, t.critical || 'Critical' ) +
			metric( counts.serious, t.serious || 'Serious' ) +
			metric( counts.moderate, t.moderate || 'Moderate' ) +
			metric( counts.minor, t.minor || 'Minor' ) +
			metric( ( results.passes || [] ).length, t.passed || 'Passed checks' ) +
		'</div>';

		if ( v.length ) {
			html += '<ul>';
			v.slice( 0, 25 ).forEach( function ( item ) {
				var impact = item.impact || 'minor';
				html += '<li><strong>[' + esc( t[ impact ] || impact ) + ']</strong> ' +
					esc( item.help || item.id ) +
					' — ' + esc( ( t.elements || '%d element(s)' ).replace( '%d', ( item.nodes || [] ).length ) ) + '</li>';
			} );
			html += '</ul>';
		} else {
			html += '<p style="color:#007017;">' + esc( t.noViolations || 'No WCAG 2.0 A/AA violations detected by the automated scan. Manual testing is still required.' ) + '</p>';
		}
		resultsEl.innerHTML = html;
	}

	function saveResults( url, title, results ) {
		fetch( cfg.restUrl, {
			method: 'POST',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': cfg.nonce
			},
			body: JSON.stringify( {
				url: url,
				title: title,
				results: { violations: results.violations || [] }
			} )
		} ).then( function ( r ) {
			return r.json();
		} ).then( function () {
			setStatus( t.saved || 'Scan saved.' );
			runBtn.disabled = false;
		} ).catch( function () {
			setStatus( t.error || 'Scan failed.', true );
			runBtn.disabled = false;
		} );
	}

	// --- helpers -----------------------------------------------------------
	function metric( n, label ) {
		return '<div class="oa-scan-metric"><strong>' + Number( n ) + '</strong>' + esc( label ) + '</div>';
	}
	function setStatus( msg, isError ) {
		statusEl.textContent = msg;
		statusEl.style.color = isError ? '#b32d2e' : '';
	}
	function finishError( msg ) {
		setStatus( t.error || 'Scan failed.', true );
		resultsEl.innerHTML = '<p style="color:#b32d2e;">' + esc( msg ) + '</p>';
		runBtn.disabled = false;
	}
	function sameOrigin( url ) {
		try {
			var a = document.createElement( 'a' );
			a.href = url;
			return a.origin === window.location.origin;
		} catch ( e ) {
			return false;
		}
	}
	function esc( s ) {
		return String( s ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ];
		} );
	}
} )();
