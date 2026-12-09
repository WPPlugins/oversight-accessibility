/**
 * Oversight Accessibility — front-end toolbar.
 *
 * Vanilla JS, no dependencies. Renders an accessible toggle button + a
 * card-grid panel of adjustments, applies visitor preferences to the document,
 * and persists them to localStorage. The widget UI is itself keyboard-operable
 * and screen-reader friendly (ARIA dialog pattern with a focus trap).
 *
 * © Oversight — assistive tool only; not a guarantee of legal compliance.
 */
( function () {
	'use strict';

	var cfg = window.OversightA11y || {};
	if ( ! cfg.widget ) {
		return;
	}

	var STORAGE_KEY = 'oversightA11yPrefs';
	var t = cfg.i18n || {};
	var f = cfg.features || {};
	var root = document.documentElement;

	// Default preference state.
	var defaults = {
		fontStep: 0,        // -3 .. 5   (percentage steps of 10)
		wordStep: 0,        // 0 .. 6
		letterStep: 0,      // 0 .. 6
		lineStep: 0,        // 0 .. 6
		filterMode: '',     // '' | grayscale | monochrome | invert
		contrastMode: '',   // '' | high | dark | light
		cursor: '',         // '' | light | dark
		highlightLinks: false,
		highlightTitles: false,
		readableFont: false,
		hideImages: false,
		imageAltHover: false,
		imageAltShow: false,
		stopAnimations: false,
		readingGuide: false,
		keyboardNav: false,
		readAloud: false,
		screenReader: false,
		screenReaderAdapt: false,
		readerRate: 1
	};

	var state = loadState();

	// -----------------------------------------------------------------------
	// Persistence.
	// -----------------------------------------------------------------------
	function loadState() {
		try {
			var raw = window.localStorage.getItem( STORAGE_KEY );
			if ( raw ) {
				return Object.assign( {}, defaults, JSON.parse( raw ) );
			}
		} catch ( e ) {}
		return Object.assign( {}, defaults );
	}

	function saveState() {
		try {
			window.localStorage.setItem( STORAGE_KEY, JSON.stringify( state ) );
		} catch ( e ) {}
	}

	// -----------------------------------------------------------------------
	// Inline SVG icons (stroke = currentColor).
	// -----------------------------------------------------------------------
	function svg( inner ) {
		return '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' + inner + '</svg>';
	}
	// Half-filled circle helpers (universal contrast glyphs).
	var HALF_L = '<path d="M12 3.5a8.5 8.5 0 0 0 0 17z" fill="currentColor" stroke="none"/>';
	var HALF_R = '<path d="M12 3.5a8.5 8.5 0 0 1 0 17z" fill="currentColor" stroke="none"/>';
	var icons = {
		// Colour / contrast: four distinct, clean glyphs.
		grayscale: svg( '<path d="M12 3.4c3.6 3.7 5.6 6.5 5.6 9.5a5.6 5.6 0 0 1-11.2 0c0-3 2-5.8 5.6-9.5z"/><path d="M12 3.4c3.6 3.7 5.6 6.5 5.6 9.5a5.6 5.6 0 0 1-5.6 5.6z" fill="currentColor" stroke="none"/>' ),
		monochrome: svg( '<rect x="4" y="4" width="16" height="16" rx="3.5"/><path d="M12 4h4.5a3.5 3.5 0 0 1 3.5 3.5v9a3.5 3.5 0 0 1-3.5 3.5H12z" fill="currentColor" stroke="none"/>' ),
		invert: svg( '<circle cx="12" cy="12" r="8.5"/>' + HALF_R ),
		contrast: svg( '<circle cx="12" cy="12" r="8.5"/>' + HALF_L ),
		moon: svg( '<path d="M20 14.5A8 8 0 1 1 9.5 4a6.5 6.5 0 0 0 10.5 10.5z"/>' ),
		sun: svg( '<circle cx="12" cy="12" r="4.3"/><path d="M12 2.5v2.2M12 19.3v2.2M2.5 12h2.2M19.3 12h2.2M5.2 5.2l1.6 1.6M17.2 17.2l1.6 1.6M18.8 5.2l-1.6 1.6M6.8 17.2l-1.6 1.6"/>' ),
		speaker: svg( '<path d="M4 9.5v5h3.5L13 19V5L7.5 9.5H4z" fill="currentColor" stroke="none"/><path d="M16.5 9a4 4 0 0 1 0 6"/><path d="M18.9 6.6a7.5 7.5 0 0 1 0 10.8"/>' ),
		reader: svg( '<path d="M5 13v-1a7 7 0 0 1 14 0v1"/><rect x="3.2" y="12.8" width="4.4" height="7" rx="1.6"/><rect x="16.4" y="12.8" width="4.4" height="7" rx="1.6"/>' ),
		link: svg( '<path d="M9.6 14.4a3.6 3.6 0 0 0 5.1 0l2.8-2.8a3.6 3.6 0 0 0-5.1-5.1l-1 1"/><path d="M14.4 9.6a3.6 3.6 0 0 0-5.1 0l-2.8 2.8a3.6 3.6 0 0 0 5.1 5.1l1-1"/>' ),
		screenReader: svg( '<circle cx="12" cy="4.6" r="1.9"/><path d="M4.5 8.7c2.4.8 5 1.1 7.5 1.1s5.1-.3 7.5-1.1"/><path d="M12 9.5v5.5M12 15l-3 5.4M12 15l3 5.4"/>' ),
		hideImages: svg( '<rect x="3.5" y="4.5" width="17" height="15" rx="2.6"/><circle cx="9" cy="10" r="1.7"/><path d="M4.6 17.6l4.3-3.8 2.7 2.3"/><path d="M4 4l16 16"/>' ),
		altHover: svg( '<rect x="3" y="4.5" width="14" height="11" rx="2"/><circle cx="7.5" cy="9" r="1.4"/><path d="M4 13l2.8-2.3 1.9 1.6"/><path d="M13.5 14.5l6 2.3-2.4 1-1 2.4z" fill="currentColor" stroke="none"/>' ),
		altShow: svg( '<rect x="3.5" y="4" width="17" height="10.5" rx="2"/><circle cx="8.5" cy="8" r="1.5"/><path d="M4.5 12l3.4-2.7 2.2 1.8"/><path d="M6 18h12M6 20.6h8"/>' ),
		readableFont: svg( '<path d="M3.5 19 7.5 7l4 12M4.8 15h5.4"/><circle cx="17.6" cy="15.6" r="2.6"/><path d="M20.2 13v5.2"/>' ),
		readingGuide: svg( '<path d="M3 6.5h18M3 17.5h18"/><rect x="3" y="10.4" width="18" height="3.2" rx="1.3" fill="currentColor" stroke="none"/>' ),
		cursorLight: svg( '<path d="M6 3.5l4.8 15 2.2-6.4 6.4-2.2z"/>' ),
		cursorDark: svg( '<path d="M6 3.5l4.8 15 2.2-6.4 6.4-2.2z" fill="currentColor"/>' ),
		highlightTitles: svg( '<path d="M4 7v10M11 7v10M4 12h7"/><path d="M18 7.5v9.5M15.8 9.2 18 7.5M15.9 17h4.2"/>' ),
		stopAnimations: svg( '<circle cx="12" cy="12" r="8.5"/><path d="M9.7 9.2v5.6M14.3 9.2v5.6"/>' ),
		keyboard: svg( '<rect x="2.5" y="6.5" width="19" height="11" rx="2.2"/><path d="M6 10h.01M9.5 10h.01M13 10h.01M16.5 10h.01M7.5 13.8h9"/>' ),
		reset: svg( '<path d="M20 12a8 8 0 1 1-2.4-5.7"/><path d="M20 4.2v3.6h-3.6"/>' )
	};

	// -----------------------------------------------------------------------
	// Apply state to the document.
	// -----------------------------------------------------------------------
	function apply() {
		// Font scaling (percentage on <html> — helps rem/em themes).
		root.style.fontSize = ( 100 + state.fontStep * 10 ) + '%';

		// Spacing via CSS custom properties consumed by widget.css.
		root.style.setProperty( '--oa-word-spacing', state.wordStep ? ( state.wordStep * 0.12 ) + 'em' : '' );
		root.style.setProperty( '--oa-letter-spacing', state.letterStep ? ( state.letterStep * 0.06 ) + 'em' : '' );
		root.style.setProperty( '--oa-line-height', state.lineStep ? ( 1.5 + state.lineStep * 0.3 ) : '' );
		toggleClass( 'oa-word-spacing', state.wordStep > 0 );
		toggleClass( 'oa-letter-spacing', state.letterStep > 0 );
		toggleClass( 'oa-line-spacing', state.lineStep > 0 );

		// Filter modes (mutually exclusive).
		[ 'grayscale', 'monochrome', 'invert' ].forEach( function ( m ) {
			toggleClass( 'oa-filter-' + m, state.filterMode === m );
		} );

		// Contrast modes (mutually exclusive).
		[ 'high', 'dark', 'light' ].forEach( function ( m ) {
			toggleClass( 'oa-contrast-' + m, state.contrastMode === m );
		} );

		// Cursor (mutually exclusive).
		toggleClass( 'oa-cursor-light', state.cursor === 'light' );
		toggleClass( 'oa-cursor-dark', state.cursor === 'dark' );

		toggleClass( 'oa-highlight-links', state.highlightLinks );
		toggleClass( 'oa-highlight-titles', state.highlightTitles );
		toggleClass( 'oa-readable-font', state.readableFont );
		toggleClass( 'oa-hide-images', state.hideImages );
		toggleClass( 'oa-stop-animations', state.stopAnimations );
		toggleClass( 'oa-keyboard-nav', state.keyboardNav );

		updateReadingGuide();
		updateReadAloud();
		updateScreenReader();
		updateImageAlt();
		updateKeyboardNav();
		if ( state.screenReaderAdapt ) {
			enhanceForScreenReaders();
		}

		refreshTiles();
		refreshSliders();
	}

	function toggleClass( cls, on ) {
		root.classList.toggle( cls, !! on );
	}

	// -----------------------------------------------------------------------
	// Reading guide (horizontal ruler that follows the pointer).
	// -----------------------------------------------------------------------
	var guideEl = null;
	function updateReadingGuide() {
		if ( state.readingGuide && ! guideEl ) {
			guideEl = document.createElement( 'div' );
			guideEl.className = 'oa-reading-guide';
			guideEl.setAttribute( 'aria-hidden', 'true' );
			document.body.appendChild( guideEl );
			document.addEventListener( 'mousemove', moveGuide );
		} else if ( ! state.readingGuide && guideEl ) {
			document.removeEventListener( 'mousemove', moveGuide );
			guideEl.parentNode.removeChild( guideEl );
			guideEl = null;
		}
	}
	function moveGuide( e ) {
		if ( guideEl ) {
			guideEl.style.top = e.clientY + 'px';
		}
	}

	// -----------------------------------------------------------------------
	// Read aloud (browser text-to-speech). Reads text blocks on click without
	// hijacking links/buttons.
	// -----------------------------------------------------------------------
	var readAloudBound = false;
	function updateReadAloud() {
		var supported = ( 'speechSynthesis' in window );
		if ( state.readAloud && supported && ! readAloudBound ) {
			readAloudBound = true;
			root.classList.add( 'oa-read-aloud' );
			document.addEventListener( 'click', readAloudHandler, true );
		} else if ( ( ! state.readAloud || ! supported ) && readAloudBound ) {
			readAloudBound = false;
			root.classList.remove( 'oa-read-aloud' );
			document.removeEventListener( 'click', readAloudHandler, true );
			try { window.speechSynthesis.cancel(); } catch ( e ) {}
		}
	}
	function readAloudHandler( e ) {
		if ( e.target.closest( '.oa-widget' ) ) { return; }
		if ( e.target.closest( 'a, button, input, select, textarea, [role="button"]' ) ) { return; }
		var block = e.target.closest( 'p, li, h1, h2, h3, h4, h5, h6, blockquote, td, figcaption, dd, dt' );
		if ( ! block ) { return; }
		var text = ( block.innerText || block.textContent || '' ).trim();
		if ( ! text ) { return; }
		// Shared speak() auto-detects Hebrew/English and picks a matching voice.
		speak( text );
	}

	// -----------------------------------------------------------------------
	// Screen-reader mode — a reading engine on the browser's native Web Speech
	// API. Not a replacement for real assistive tech (JAWS/NVDA/VoiceOver);
	// it reads content aloud with role announcements for people who benefit
	// from text-to-speech. Sequential playback + hover-to-read + focus-to-read.
	// -----------------------------------------------------------------------
	var READABLE_SELECTOR = 'h1,h2,h3,h4,h5,h6,p,li,a,button,[role="button"],img[alt]:not([alt=""]),label,figcaption,blockquote,td,th';
	var reader = { active: false, items: [], index: -1, playing: false, bar: null, current: null, playBtn: null, speedEl: null };
	var hoverTimer = null;

	function ttsSupported() {
		return 'speechSynthesis' in window;
	}

	// Voices load asynchronously; cache them and refresh on 'voiceschanged'.
	var voiceCache = [];
	function loadVoices() {
		try { voiceCache = window.speechSynthesis.getVoices() || []; } catch ( e ) { voiceCache = []; }
	}
	if ( ttsSupported() ) {
		loadVoices();
		try {
			window.speechSynthesis.addEventListener( 'voiceschanged', loadVoices );
		} catch ( e ) {
			window.speechSynthesis.onvoiceschanged = loadVoices;
		}
	}

	/**
	 * Detect the language of a text run. Hebrew (or any RTL Semitic) wins when
	 * present, because on a Hebrew site that is the meaningful content.
	 */
	function detectLang( text ) {
		if ( /[֐-׿]/.test( text ) ) { return 'he'; } // Hebrew block.
		if ( /[؀-ۿ]/.test( text ) ) { return 'ar'; } // Arabic block.
		if ( /[A-Za-z]/.test( text ) ) { return 'en'; }
		return cfg.rtl ? 'he' : 'en';
	}

	function fullLang( code ) {
		if ( 'he' === code ) { return 'he-IL'; }
		if ( 'ar' === code ) { return 'ar'; }
		return document.documentElement.getAttribute( 'lang' ) || 'en-US';
	}

	/**
	 * Find a speech voice whose language matches the given 2-letter code.
	 */
	function pickVoiceFor( code ) {
		if ( ! voiceCache.length ) { loadVoices(); }
		for ( var i = 0; i < voiceCache.length; i++ ) {
			var v = voiceCache[ i ];
			if ( v.lang && v.lang.toLowerCase().replace( '_', '-' ).slice( 0, 2 ) === code ) {
				return v;
			}
		}
		return null;
	}

	/**
	 * Speak text with a voice matching its language. Explicitly assigning the
	 * voice object (not just utterance.lang) is what makes Hebrew actually use
	 * a Hebrew voice instead of falling back to the default English one.
	 *
	 * @param {string}   text     Text to speak.
	 * @param {Function} cb       Optional onend callback.
	 * @param {string}   langHint Optional 2-letter language override.
	 */
	function speak( text, cb, langHint ) {
		if ( ! ttsSupported() || ! text ) { if ( cb ) { cb(); } return; }
		try {
			window.speechSynthesis.cancel();
			var lang = langHint || detectLang( text );
			var u = new SpeechSynthesisUtterance( text );
			var v = pickVoiceFor( lang );
			if ( v ) {
				u.voice = v;
				u.lang = v.lang;
			} else {
				u.lang = fullLang( lang );
				if ( 'he' === lang && ! window.__oaWarnedHeVoice ) {
					window.__oaWarnedHeVoice = true;
					try { console.warn( 'Oversight Accessibility: no Hebrew speech voice is available in this browser/OS. Hebrew will use the default voice until a Hebrew voice is installed (e.g. Chrome online voices, or the Windows Hebrew language pack).' ); } catch ( e ) {}
				}
			}
			u.rate = state.readerRate || 1;
			if ( cb ) { u.onend = cb; }
			window.speechSynthesis.speak( u );
		} catch ( e ) { if ( cb ) { cb(); } }
	}

	function roleLabel( node ) {
		var tag = node.tagName.toLowerCase();
		if ( /^h[1-6]$/.test( tag ) ) { return ( t.roleHeading || 'Heading level' ) + ' ' + tag.charAt( 1 ); }
		if ( 'a' === tag ) { return t.roleLink || 'Link'; }
		if ( 'button' === tag || 'button' === node.getAttribute( 'role' ) ) { return t.roleButton || 'Button'; }
		if ( 'img' === tag ) { return t.roleImage || 'Image'; }
		if ( 'li' === tag ) { return t.roleListItem || ''; }
		if ( /^(label|input|select|textarea)$/.test( tag ) ) { return t.roleField || 'Field'; }
		return '';
	}

	function nodeText( node ) {
		if ( 'img' === node.tagName.toLowerCase() ) { return ( node.getAttribute( 'alt' ) || '' ).trim(); }
		return ( node.innerText || node.textContent || '' ).trim();
	}

	function utteranceFor( node ) {
		var text = nodeText( node );
		if ( ! text ) { return { text: '', lang: cfg.rtl ? 'he' : 'en' }; }
		var lang = detectLang( text );
		// Only prepend the (UI-language) role word when it matches the content
		// language, so an English block on a Hebrew site isn't read with a
		// Hebrew role prefix in the wrong voice.
		var uiLang = cfg.rtl ? 'he' : ( document.documentElement.getAttribute( 'lang' ) || 'en' ).slice( 0, 2 ).toLowerCase();
		var role = ( lang === uiLang ) ? roleLabel( node ) : '';
		return { text: role ? ( role + '. ' + text ) : text, lang: lang };
	}

	function collectItems() {
		var all = Array.prototype.slice.call( document.body.querySelectorAll( READABLE_SELECTOR ) );
		var candidates = all.filter( function ( n ) {
			if ( n.closest( '.oa-widget' ) ) { return false; }
			if ( ! n.getClientRects().length ) { return false; } // visible only.
			return !! nodeText( n );
		} );
		// Keep the outermost readable element (drop any that is nested inside
		// another candidate) to avoid reading the same text twice.
		return candidates.filter( function ( n ) {
			return ! candidates.some( function ( m ) { return m !== n && m.contains( n ); } );
		} );
	}

	function readerHighlight( node ) {
		if ( reader.current ) { reader.current.classList.remove( 'oa-reader-current' ); }
		reader.current = node || null;
		if ( node ) {
			node.classList.add( 'oa-reader-current' );
			try { node.scrollIntoView( { block: 'center', behavior: 'smooth' } ); } catch ( e ) { node.scrollIntoView(); }
		}
	}

	function updatePlayButton() {
		if ( ! reader.playBtn ) { return; }
		reader.playBtn.setAttribute( 'aria-label', reader.playing ? ( t.readerPause || 'Pause' ) : ( t.readerPlay || 'Play' ) );
		reader.playBtn.innerHTML = '<span aria-hidden="true">' + ( reader.playing ? '❚❚' : '▶' ) + '</span>';
	}

	function speakCurrent() {
		var node = reader.items[ reader.index ];
		if ( ! node ) { readerStop(); return; }
		readerHighlight( node );
		var u = utteranceFor( node );
		speak( u.text, function () {
			if ( reader.playing && reader.index < reader.items.length - 1 ) {
				reader.index++;
				speakCurrent();
			} else {
				reader.playing = false;
				updatePlayButton();
			}
		}, u.lang );
	}

	function readerPlayPause() {
		if ( reader.playing ) {
			reader.playing = false;
			try { window.speechSynthesis.cancel(); } catch ( e ) {}
			updatePlayButton();
			return;
		}
		if ( ! reader.items.length ) { reader.items = collectItems(); }
		if ( ! reader.items.length ) { return; }
		if ( reader.index < 0 ) { reader.index = 0; }
		reader.playing = true;
		updatePlayButton();
		speakCurrent();
	}

	function readerStep( delta ) {
		if ( ! reader.items.length ) { reader.items = collectItems(); }
		if ( ! reader.items.length ) { return; }
		reader.index = Math.max( 0, Math.min( reader.items.length - 1, ( reader.index < 0 ? 0 : reader.index ) + delta ) );
		reader.playing = true;
		updatePlayButton();
		speakCurrent();
	}

	function readerStop() {
		reader.playing = false;
		reader.index = -1;
		try { window.speechSynthesis.cancel(); } catch ( e ) {}
		readerHighlight( null );
		updatePlayButton();
	}

	function readerSetRate( delta ) {
		var r = Math.round( ( ( state.readerRate || 1 ) + delta ) * 4 ) / 4;
		state.readerRate = Math.max( 0.5, Math.min( 2, r ) );
		if ( reader.speedEl ) { reader.speedEl.textContent = state.readerRate + '×'; }
		saveState();
	}

	function readerHover( target ) {
		if ( ! reader.active || ! target ) { return; }
		if ( target.closest( '.oa-widget' ) ) { return; }
		var node = target.closest( READABLE_SELECTOR );
		if ( ! node || ! nodeText( node ) && 'img' !== node.tagName.toLowerCase() ) { return; }
		reader.playing = false;
		updatePlayButton();
		readerHighlight( node );
		var u = utteranceFor( node );
		speak( u.text, null, u.lang );
	}
	function readerHoverEvent( e ) {
		if ( ! reader.active ) { return; }
		var target = e.target;
		clearTimeout( hoverTimer );
		hoverTimer = setTimeout( function () { readerHover( target ); }, 240 );
	}
	function readerFocusEvent( e ) {
		if ( ! reader.active ) { return; }
		var node = e.target;
		if ( ! node || ! node.closest || node.closest( '.oa-widget' ) ) { return; }
		if ( 'function' === typeof node.matches && node.matches( READABLE_SELECTOR ) ) {
			var u = utteranceFor( node );
			speak( u.text, null, u.lang );
		}
	}

	function barButton( symbol, labelKey, handler ) {
		var b = el( 'button', { type: 'button', 'aria-label': t[ labelKey ] || labelKey } );
		b.innerHTML = '<span aria-hidden="true">' + symbol + '</span>';
		b.addEventListener( 'click', handler );
		return b;
	}

	function buildReaderBar() {
		reader.playBtn = barButton( '▶', 'readerPlay', readerPlayPause );

		reader.speedEl = el( 'span', { class: 'oa-reader-rate', text: ( state.readerRate || 1 ) + '×' } );
		var speed = el( 'span', { class: 'oa-reader-speed' }, [
			barButton( '−', 'readerSlower', function () { readerSetRate( -0.25 ); } ),
			reader.speedEl,
			barButton( '+', 'readerFaster', function () { readerSetRate( 0.25 ); } )
		] );

		// In RTL, "previous" is visually on the right; keep logical order.
		var closeBtn = barButton( '✕', 'readerClose', function () {
			state.screenReader = false;
			apply();
			saveState();
		} );

		var bar = el( 'div', { class: 'oa-reader-bar', role: 'toolbar', 'aria-label': t.screenReaderMode || 'Screen reader', hidden: 'hidden' }, [
			barButton( '⏮', 'readerPrev', function () { readerStep( -1 ); } ),
			reader.playBtn,
			barButton( '⏭', 'readerNext', function () { readerStep( 1 ); } ),
			barButton( '⏹', 'readerStop', readerStop ),
			speed,
			closeBtn
		] );
		return bar;
	}

	function updateScreenReader() {
		var on = state.screenReader && ttsSupported();
		if ( on && ! reader.active ) {
			reader.active = true;
			reader.items = [];
			reader.index = -1;
			if ( ! reader.bar ) {
				reader.bar = buildReaderBar();
				( widgetContainer || mount ).appendChild( reader.bar );
			}
			reader.bar.hidden = false;
			updatePlayButton();
			document.addEventListener( 'mouseover', readerHoverEvent, true );
			document.addEventListener( 'focusin', readerFocusEvent, true );
		} else if ( ! on && reader.active ) {
			reader.active = false;
			readerStop();
			if ( reader.bar ) { reader.bar.hidden = true; }
			document.removeEventListener( 'mouseover', readerHoverEvent, true );
			document.removeEventListener( 'focusin', readerFocusEvent, true );
		}
	}

	// -----------------------------------------------------------------------
	// Screen-reader adaptation: conservative, one-way ARIA enhancements.
	// -----------------------------------------------------------------------
	var enhanced = false;
	function enhanceForScreenReaders() {
		if ( enhanced ) { return; }
		enhanced = true;

		if ( ! document.querySelector( 'main, [role="main"]' ) ) {
			var main = document.querySelector( '#content, #main, .site-content, .content-area' );
			if ( main ) { main.setAttribute( 'role', 'main' ); }
		}
		document.querySelectorAll( 'nav:not([role])' ).forEach( function ( n ) { n.setAttribute( 'role', 'navigation' ); } );
		document.querySelectorAll( 'input:not([type=hidden]), select, textarea' ).forEach( function ( ctrl ) {
			if ( ctrl.getAttribute( 'aria-label' ) || ctrl.getAttribute( 'aria-labelledby' ) || ctrl.getAttribute( 'title' ) ) { return; }
			if ( ctrl.id && document.querySelector( 'label[for="' + ctrl.id.replace( /"/g, '\\"' ) + '"]' ) ) { return; }
			if ( ctrl.closest( 'label' ) ) { return; }
			var name = ctrl.getAttribute( 'placeholder' ) || ctrl.getAttribute( 'name' ) || ctrl.type;
			if ( name ) { ctrl.setAttribute( 'aria-label', String( name ).replace( /[-_]+/g, ' ' ) ); }
		} );
	}

	// -----------------------------------------------------------------------
	// Image descriptions — reveal each image's alt text, either as a caption
	// under the image (permanent) or as a tooltip that follows the pointer
	// (hover). Helps low-vision and cognitively-impaired users, and surfaces
	// missing alt text.
	// -----------------------------------------------------------------------
	var altTip = null;
	var altHoverBound = false;

	function eligibleImage( img ) {
		return img && 'img' === img.tagName.toLowerCase() && ! ( img.closest && img.closest( '.oa-widget' ) );
	}

	// Permanent captions — rendered as a positioned overlay pinned to the
	// bottom of each image (does NOT insert into document flow, so it never
	// disturbs the page layout). Overlays are repositioned on scroll/resize.
	var altOverlays = [];
	var altRepositionScheduled = false;

	function scheduleAltReposition() {
		if ( altRepositionScheduled ) { return; }
		altRepositionScheduled = true;
		var run = function () {
			altRepositionScheduled = false;
			repositionAltOverlays();
		};
		if ( window.requestAnimationFrame ) { window.requestAnimationFrame( run ); } else { window.setTimeout( run, 16 ); }
	}

	function clearAltOverlays() {
		for ( var i = 0; i < altOverlays.length; i++ ) {
			if ( altOverlays[ i ].el.parentNode ) { altOverlays[ i ].el.parentNode.removeChild( altOverlays[ i ].el ); }
		}
		altOverlays = [];
		window.removeEventListener( 'scroll', scheduleAltReposition, true );
		window.removeEventListener( 'resize', scheduleAltReposition );
	}

	function applyPermanentAlt() {
		clearAltOverlays();
		if ( ! state.imageAltShow ) { return; }

		var imgs = document.querySelectorAll( 'img' );
		Array.prototype.forEach.call( imgs, function ( img ) {
			if ( ! eligibleImage( img ) || ! img.getClientRects().length ) { return; }
			var alt = ( img.getAttribute( 'alt' ) || '' ).trim();
			var lbl = el( 'div', { class: alt ? 'oa-alt-overlay' : 'oa-alt-overlay oa-alt-overlay-empty' } );
			lbl.textContent = alt ? alt : ( t.altNone || 'No image description' );
			// Append OUTSIDE the widget's stacking context so the overlay sits
			// below the toolbar (its z-index is lower than .oa-widget).
			( mount || document.body ).appendChild( lbl );
			altOverlays.push( { el: lbl, img: img } );
		} );

		repositionAltOverlays();
		window.addEventListener( 'scroll', scheduleAltReposition, true );
		window.addEventListener( 'resize', scheduleAltReposition );
	}

	function repositionAltOverlays() {
		for ( var i = 0; i < altOverlays.length; i++ ) {
			var o = altOverlays[ i ];
			if ( ! o.img.getClientRects().length ) { o.el.style.display = 'none'; continue; }
			var r = o.img.getBoundingClientRect();
			o.el.style.display = 'block';
			o.el.style.left = r.left + 'px';
			o.el.style.width = r.width + 'px';
			o.el.style.top = ( r.bottom - o.el.offsetHeight ) + 'px';
		}
	}

	// Hover tooltip.
	function ensureAltTip() {
		if ( ! altTip ) {
			altTip = el( 'div', { class: 'oa-alt-tip', 'aria-hidden': 'true' } );
			( widgetContainer || mount ).appendChild( altTip );
		}
		return altTip;
	}
	function altHoverOver( e ) {
		var img = ( e.target && e.target.closest ) ? e.target.closest( 'img' ) : null;
		if ( ! eligibleImage( img ) ) { return; }
		var alt = ( img.getAttribute( 'alt' ) || '' ).trim();
		var tip = ensureAltTip();
		tip.textContent = alt ? alt : ( t.altNone || 'No image description' );
		tip.classList.toggle( 'oa-alt-tip-empty', ! alt );
		tip.style.display = 'block';
		positionAltTip( e );
	}
	function altHoverMove( e ) {
		if ( altTip && 'block' === altTip.style.display ) { positionAltTip( e ); }
	}
	function altHoverOut( e ) {
		var img = ( e.target && e.target.closest ) ? e.target.closest( 'img' ) : null;
		if ( img ) { hideAltTip(); }
	}
	function positionAltTip( e ) {
		if ( ! altTip ) { return; }
		var pad = 16;
		var w = altTip.offsetWidth || 200;
		var x = e.clientX + pad;
		if ( x + w > window.innerWidth ) { x = e.clientX - w - pad; }
		altTip.style.left = Math.max( 4, x ) + 'px';
		altTip.style.top = ( e.clientY + pad ) + 'px';
	}
	function hideAltTip() {
		if ( altTip ) { altTip.style.display = 'none'; }
	}

	function updateImageAlt() {
		if ( state.imageAltHover && ! altHoverBound ) {
			altHoverBound = true;
			document.addEventListener( 'mouseover', altHoverOver, true );
			document.addEventListener( 'mousemove', altHoverMove, true );
			document.addEventListener( 'mouseout', altHoverOut, true );
		} else if ( ! state.imageAltHover && altHoverBound ) {
			altHoverBound = false;
			document.removeEventListener( 'mouseover', altHoverOver, true );
			document.removeEventListener( 'mousemove', altHoverMove, true );
			document.removeEventListener( 'mouseout', altHoverOut, true );
			hideAltTip();
		}
		applyPermanentAlt();
	}

	// -----------------------------------------------------------------------
	// DOM helpers.
	// -----------------------------------------------------------------------
	var mount = document.getElementById( 'oversight-a11y-root' ) || document.body;
	var panel, toggleBtn, widgetContainer = null;
	var tileRegistry = [];
	var sliderRegistry = [];

	function el( tag, attrs, children ) {
		var node = document.createElement( tag );
		attrs = attrs || {};
		Object.keys( attrs ).forEach( function ( k ) {
			if ( k === 'text' ) { node.textContent = attrs[ k ]; }
			else if ( k === 'html' ) { node.innerHTML = attrs[ k ]; }
			else { node.setAttribute( k, attrs[ k ] ); }
		} );
		( children || [] ).forEach( function ( c ) { if ( c ) { node.appendChild( c ); } } );
		return node;
	}

	function iconSvg( name ) {
		// Font Awesome 7 solid glyphs (viewBox 0 0 640 640).
		var paths = {
			// person-limbs-wide.
			accessibility: '<path d="M264 88C264 57.1 289.1 32 320 32C350.9 32 376 57.1 376 88C376 118.9 350.9 144 320 144C289.1 144 264 118.9 264 88zM117.1 126.7C126.6 111.8 146.4 107.5 161.3 117L243.2 169.5C266.1 184.2 292.8 192 320 192C347.2 192 373.9 184.2 396.8 169.5L478.7 117C493.6 107.5 513.4 111.8 522.9 126.7C532.4 141.6 528.1 161.4 513.2 170.9L431.3 223.4C421.3 229.8 410.8 235.3 399.9 239.9L399.9 350.2C399.9 368.8 403.2 387.4 409.5 404.9L414.3 418.1L414.3 418.2L461.9 549.1C467.2 563.6 461.3 579.5 448.6 587.3C446.8 588.4 444.8 589.4 442.8 590.1C428.3 595.4 412.4 589.5 404.6 576.8C403.5 575 402.5 573 401.8 571L354.2 440.1L354.2 440C348.9 425.6 335.2 416 319.9 416C304.5 416 290.8 425.6 285.6 440L238.1 570.9C232.4 586.5 215.9 595 200.2 591C199.2 590.7 198.1 590.4 197.1 590C180.5 584 171.9 565.6 178 549L225.6 418.1L230.4 404.8C236.8 387.3 240 368.8 240 350.1L240 239.8C229.1 235.2 218.7 229.7 208.7 223.3L126.8 170.9C111.9 161.4 107.6 141.6 117.1 126.7z"/>',
			// accessible-icon (dynamic wheelchair symbol).
			wheelchair: '<path d="M519.9 319.8L507 477.1C503.7 517.8 443.1 512.2 446.4 472.2L456.4 349.7L415.3 352C425.4 372.7 431.1 395.9 431.1 420.5C431.1 461.7 415 499.2 388.8 527L349.5 487.7C407.4 424 362.6 320.5 275.5 320.5C249.6 320.5 226 330.4 208.3 346.5L169 307.2C191 286.5 219.1 272.1 250.4 267L325.7 181.3L283.1 156.5L231.5 202.5C201.5 229.3 160.9 184 191 157.1L259 96.4C268.8 87.6 283.1 86.2 294.5 92.8C294.5 92.8 433.8 173.7 434 173.9C450.2 184 454.7 209.9 440.1 226.5L381.7 293L487.8 287.1C506.3 286 521.4 301.5 519.9 319.8zM455 165.8C483.1 165.8 505.9 143 505.9 114.9C505.9 86.8 483.1 64 455 64C426.9 64 404.1 86.8 404.1 114.9C404.1 143 426.9 165.8 455 165.8zM275.6 520.5C195 520.5 148.2 429.9 192.9 364.4L153.2 324.7C132.4 351 120 384.3 120 420.4C120 551.1 270.7 621.8 371.4 542.9L331.7 503.2C315.7 514.1 296.4 520.5 275.6 520.5z"/>',
			eye: '<path d="M320 96C239.2 96 174.5 132.8 127.4 176.6C80.6 220.1 49.3 272 34.4 307.7C31.1 315.6 31.1 324.4 34.4 332.3C49.3 368 80.6 420 127.4 463.4C174.5 507.1 239.2 544 320 544C400.8 544 465.5 507.2 512.6 463.4C559.4 419.9 590.7 368 605.6 332.3C608.9 324.4 608.9 315.6 605.6 307.7C590.7 272 559.4 220 512.6 176.6C465.5 132.9 400.8 96 320 96zM176 320C176 240.5 240.5 176 320 176C399.5 176 464 240.5 464 320C464 399.5 399.5 464 320 464C240.5 464 176 399.5 176 320zM320 256C320 291.3 291.3 320 256 320C244.5 320 233.7 317 224.3 311.6C223.3 322.5 224.2 333.7 227.2 344.8C240.9 396 293.6 426.4 344.8 412.7C396 399 426.4 346.3 412.7 295.1C400.5 249.4 357.2 220.3 311.6 224.3C316.9 233.6 320 244.4 320 256z"/>'
		};
		return '<svg viewBox="0 0 640 640" width="60%" height="60%" fill="currentColor" aria-hidden="true" focusable="false">' + ( paths[ name ] || paths.accessibility ) + '</svg>';
	}

	// -----------------------------------------------------------------------
	// Tiles.
	// -----------------------------------------------------------------------
	function isTileActive( d ) {
		if ( d.kind === 'filter' ) { return state.filterMode === d.val; }
		if ( d.kind === 'contrast' ) { return state.contrastMode === d.val; }
		if ( d.kind === 'cursor' ) { return state.cursor === d.val; }
		return !! state[ d.field ];
	}

	// Perform a tile descriptor's action (shared by click + keyboard shortcut).
	function activateDescriptor( d ) {
		if ( d.kind === 'filter' ) {
			state.filterMode = ( state.filterMode === d.val ) ? '' : d.val;
		} else if ( d.kind === 'contrast' ) {
			state.contrastMode = ( state.contrastMode === d.val ) ? '' : d.val;
		} else if ( d.kind === 'cursor' ) {
			state.cursor = ( state.cursor === d.val ) ? '' : d.val;
		} else {
			state[ d.field ] = ! state[ d.field ];
		}
		apply();
		saveState();
	}

	function buildTile( d ) {
		if ( ! f[ d.feat ] ) { return null; }
		var label = t[ d.label ] || d.label;
		var iconSpan = el( 'span', { class: 'oa-tile-icon', html: icons[ d.icon ] || '' } );
		var labelSpan = el( 'span', { class: 'oa-tile-label', text: label } );
		var children = [ iconSpan, labelSpan ];
		if ( d.key ) {
			children.push( el( 'span', { class: 'oa-tile-key', 'aria-hidden': 'true', text: d.key } ) );
		}
		var attrs = {
			type: 'button',
			class: 'oa-tile',
			'aria-pressed': isTileActive( d ) ? 'true' : 'false',
			'aria-label': label
		};
		if ( d.key ) { attrs['aria-keyshortcuts'] = d.key; }
		var btn = el( 'button', attrs, children );

		btn.addEventListener( 'click', function () { activateDescriptor( d ); } );

		tileRegistry.push( { btn: btn, desc: d } );
		return btn;
	}

	function refreshTiles() {
		tileRegistry.forEach( function ( entry ) {
			var active = isTileActive( entry.desc );
			entry.btn.setAttribute( 'aria-pressed', active ? 'true' : 'false' );
			entry.btn.classList.toggle( 'oa-active', active );
		} );
	}

	function tileGrid( descriptors ) {
		var grid = el( 'div', { class: 'oa-tiles' } );
		var count = 0;
		descriptors.forEach( function ( d ) {
			var tile = buildTile( d );
			if ( tile ) { grid.appendChild( tile ); count++; }
		} );
		return count ? grid : null;
	}

	// -----------------------------------------------------------------------
	// Keyboard navigation: single-key shortcuts (active only while the
	// keyboard-nav mode is on). Keys are matched by physical position
	// (event.code) so they work regardless of Hebrew/English layout, and the
	// matching key is shown as a badge on each tile.
	// -----------------------------------------------------------------------
	var kbdBound = false;

	function resetAll() {
		state = Object.assign( {}, defaults );
		apply();
		saveState();
	}

	// Map a display char ("G", "1") to its physical KeyboardEvent.code.
	function charToCode( ch ) {
		return /^[0-9]$/.test( ch ) ? ( 'Digit' + ch ) : ( 'Key' + ch.toUpperCase() );
	}

	function flashTile( btn ) {
		btn.classList.add( 'oa-flash' );
		setTimeout( function () { btn.classList.remove( 'oa-flash' ); }, 320 );
	}

	function kbdHandler( e ) {
		if ( ! state.keyboardNav ) { return; }
		// Plain keys only — never hijack modifier combos (copy/paste, browser).
		if ( e.altKey || e.ctrlKey || e.metaKey ) { return; }
		// Never fire while the user is typing in a form field.
		var ae = document.activeElement;
		if ( ae ) {
			var tn = ( ae.tagName || '' ).toLowerCase();
			if ( ae.isContentEditable || 'input' === tn || 'textarea' === tn || 'select' === tn ) { return; }
		}
		if ( 'KeyR' === e.code ) {
			e.preventDefault();
			resetAll();
			return;
		}
		for ( var i = 0; i < tileRegistry.length; i++ ) {
			var entry = tileRegistry[ i ];
			if ( entry.desc.key && charToCode( entry.desc.key ) === e.code ) {
				e.preventDefault();
				activateDescriptor( entry.desc );
				flashTile( entry.btn );
				return;
			}
		}
	}

	function updateKeyboardNav() {
		if ( widgetContainer ) {
			widgetContainer.classList.toggle( 'oa-show-keys', !! state.keyboardNav );
		}
		if ( state.keyboardNav && ! kbdBound ) {
			kbdBound = true;
			document.addEventListener( 'keydown', kbdHandler, true );
		} else if ( ! state.keyboardNav && kbdBound ) {
			kbdBound = false;
			document.removeEventListener( 'keydown', kbdHandler, true );
		}
	}

	// -----------------------------------------------------------------------
	// Sliders.
	// -----------------------------------------------------------------------
	function buildSlider( d ) {
		if ( ! f[ d.feat ] ) { return null; }

		var valueEl = el( 'span', { class: 'oa-slider-value', text: d.fmt( state[ d.field ] ) } );
		var fillEl = el( 'span', { class: 'oa-slider-fill' } );
		var track = el( 'div', { class: 'oa-slider-track' }, [ fillEl, valueEl ] );

		var dec = el( 'button', { type: 'button', class: 'oa-circle', 'aria-label': ( t[ d.dec ] || t.decrease ) }, [] );
		dec.innerHTML = '<span aria-hidden="true">−</span>';
		var inc = el( 'button', { type: 'button', class: 'oa-circle', 'aria-label': ( t[ d.inc ] || t.increase ) }, [] );
		inc.innerHTML = '<span aria-hidden="true">+</span>';

		dec.addEventListener( 'click', function () { setStep( d, Math.max( d.min, state[ d.field ] - 1 ) ); } );
		inc.addEventListener( 'click', function () { setStep( d, Math.min( d.max, state[ d.field ] + 1 ) ); } );

		var row = el( 'div', { class: 'oa-slider-row' }, [ dec, track, inc ] );
		var labels = el( 'div', { class: 'oa-slider-labels' }, [
			el( 'button', { type: 'button', class: 'oa-slider-endlabel' }, [ document.createTextNode( t[ d.dec ] || '' ) ] ),
			el( 'button', { type: 'button', class: 'oa-slider-midlabel' }, [ document.createTextNode( t[ d.mid ] || '' ) ] ),
			el( 'button', { type: 'button', class: 'oa-slider-endlabel' }, [ document.createTextNode( t[ d.inc ] || '' ) ] )
		] );
		// Wire end/mid labels for convenience (match reference behavior).
		labels.children[ 0 ].addEventListener( 'click', function () { setStep( d, Math.max( d.min, state[ d.field ] - 1 ) ); } );
		labels.children[ 1 ].addEventListener( 'click', function () { setStep( d, 0 ); } ); // reset this slider.
		labels.children[ 2 ].addEventListener( 'click', function () { setStep( d, Math.min( d.max, state[ d.field ] + 1 ) ); } );

		sliderRegistry.push( { desc: d, valueEl: valueEl, fillEl: fillEl } );

		return el( 'div', { class: 'oa-slider-block' }, [
			el( 'h3', { class: 'oa-section-title', text: t[ d.title ] || d.title } ),
			row,
			labels
		] );
	}

	function setStep( d, val ) {
		state[ d.field ] = val;
		apply();
		saveState();
	}

	function refreshSliders() {
		sliderRegistry.forEach( function ( s ) {
			var d = s.desc;
			var v = state[ d.field ];
			s.valueEl.textContent = d.fmt( v );
			var pct = ( ( v - d.min ) / ( d.max - d.min ) ) * 100;
			s.fillEl.style.width = pct + '%';
		} );
	}

	// -----------------------------------------------------------------------
	// Descriptors (feature keys map 1:1 to admin toggles).
	// -----------------------------------------------------------------------
	var colorTiles = [
		{ feat: 'grayscale', icon: 'grayscale', label: 'grayscale', kind: 'filter', val: 'grayscale', key: '1' },
		{ feat: 'invert_colors', icon: 'invert', label: 'invertColors', kind: 'filter', val: 'invert', key: '2' },
		{ feat: 'high_contrast', icon: 'contrast', label: 'highContrast', kind: 'contrast', val: 'high', key: '3' },
		{ feat: 'monochrome', icon: 'monochrome', label: 'monochrome', kind: 'filter', val: 'monochrome', key: '4' },
		{ feat: 'dark_mode', icon: 'moon', label: 'darkMode', kind: 'contrast', val: 'dark', key: '5' },
		{ feat: 'light_mode', icon: 'sun', label: 'lightMode', kind: 'contrast', val: 'light', key: '6' },
		{ feat: 'read_aloud', icon: 'speaker', label: 'readAloud', kind: 'bool', field: 'readAloud', key: '7' },
		{ feat: 'screen_reader', icon: 'reader', label: 'screenReaderMode', kind: 'bool', field: 'screenReader', key: '8' }
	];
	var sliders = [
		{ feat: 'font_size', field: 'fontStep', min: -3, max: 5, title: 'fontSize', dec: 'sizeDecrease', mid: 'sizeReset', inc: 'sizeIncrease', fmt: function ( v ) { return ( 100 + v * 10 ) + '%'; } },
		{ feat: 'word_spacing', field: 'wordStep', min: 0, max: 6, title: 'wordSpacing', dec: 'spacingDecrease', mid: 'spacingReset', inc: 'spacingIncrease', fmt: function ( v ) { return String( v ); } },
		{ feat: 'letter_spacing', field: 'letterStep', min: 0, max: 6, title: 'letterSpacing', dec: 'spacingDecrease', mid: 'spacingReset', inc: 'spacingIncrease', fmt: function ( v ) { return String( v ); } },
		{ feat: 'line_spacing', field: 'lineStep', min: 0, max: 6, title: 'lineSpacing', dec: 'spacingDecrease', mid: 'spacingReset', inc: 'spacingIncrease', fmt: function ( v ) { return String( v ); } }
	];
	var readingTiles = [
		{ feat: 'screen_reader_adapt', icon: 'screenReader', label: 'screenReader', kind: 'bool', field: 'screenReaderAdapt', key: '0' },
		{ feat: 'hide_images', icon: 'hideImages', label: 'hideImages', kind: 'bool', field: 'hideImages', key: 'H' },
		{ feat: 'image_alt_hover', icon: 'altHover', label: 'imageAltHover', kind: 'bool', field: 'imageAltHover', key: 'T' },
		{ feat: 'image_alt_show', icon: 'altShow', label: 'imageAltShow', kind: 'bool', field: 'imageAltShow', key: 'D' },
		{ feat: 'readable_font', icon: 'readableFont', label: 'readableFont', kind: 'bool', field: 'readableFont', key: 'F' },
		{ feat: 'reading_guide', icon: 'readingGuide', label: 'readingGuide', kind: 'bool', field: 'readingGuide', key: 'G' },
		{ feat: 'big_cursor', icon: 'cursorLight', label: 'cursorLight', kind: 'cursor', val: 'light', key: 'C' },
		{ feat: 'big_cursor', icon: 'cursorDark', label: 'cursorDark', kind: 'cursor', val: 'dark', key: 'K' },
		{ feat: 'highlight_links', icon: 'link', label: 'highlightLinks', kind: 'bool', field: 'highlightLinks', key: '9' },
		{ feat: 'highlight_titles', icon: 'highlightTitles', label: 'highlightTitles', kind: 'bool', field: 'highlightTitles', key: 'E' },
		{ feat: 'stop_animations', icon: 'stopAnimations', label: 'stopAnimations', kind: 'bool', field: 'stopAnimations', key: 'S' },
		{ feat: 'keyboard_nav', icon: 'keyboard', label: 'keyboardNav', kind: 'bool', field: 'keyboardNav', key: 'N' }
	];

	// -----------------------------------------------------------------------
	// Build.
	// -----------------------------------------------------------------------
	function buildToggle() {
		var w = cfg.widget;
		toggleBtn = el( 'button', {
			type: 'button',
			class: 'oa-toggle',
			'aria-haspopup': 'dialog',
			'aria-expanded': 'false',
			'aria-controls': 'oa-panel',
			'aria-label': t.open || 'Open accessibility menu',
			html: iconSvg( w.icon )
		} );
		// Admin-configurable button + icon sizes (px), consumed by the CSS.
		if ( w.buttonSize ) { toggleBtn.style.setProperty( '--oa-btn-size', parseInt( w.buttonSize, 10 ) + 'px' ); }
		if ( w.iconSize ) { toggleBtn.style.setProperty( '--oa-icon-size', parseInt( w.iconSize, 10 ) + 'px' ); }
		// Clicking the button toggles the panel: open if closed, close if open.
		toggleBtn.addEventListener( 'click', function () {
			if ( panel && ! panel.hidden ) {
				closePanel();
			} else {
				openPanel();
			}
		} );
		return toggleBtn;
	}

	function buildPanel() {
		var body = el( 'div', { class: 'oa-panel-body' } );

		// Keyboard-shortcuts legend (shown only when keyboard-nav is active).
		body.appendChild( el( 'div', { class: 'oa-kbd-legend', role: 'note' }, [
			document.createTextNode( t.kbdHint || 'Keyboard shortcuts active — press the marked key' )
		] ) );

		var colors = tileGrid( colorTiles );
		if ( colors ) { body.appendChild( colors ); }

		sliders.forEach( function ( d ) {
			var s = buildSlider( d );
			if ( s ) { body.appendChild( s ); }
		} );

		var reading = tileGrid( readingTiles );
		if ( reading ) { body.appendChild( reading ); }

		// Footer: reset + statement link + credit.
		var resetBtn = el( 'button', { type: 'button', class: 'oa-reset', 'aria-keyshortcuts': 'R', html: icons.reset }, [] );
		resetBtn.appendChild( document.createTextNode( ' ' + ( t.reset || 'Reset settings' ) ) );
		resetBtn.appendChild( el( 'span', { class: 'oa-tile-key oa-reset-key', 'aria-hidden': 'true', text: 'R' } ) );
		resetBtn.addEventListener( 'click', resetAll );

		var footerChildren = [ resetBtn ];
		if ( cfg.statementUrl ) {
			footerChildren.push( el( 'a', { class: 'oa-statement-link', href: cfg.statementUrl, target: '_blank', rel: 'noopener noreferrer', text: cfg.statementText || t.statement || 'Accessibility statement' } ) );
		}
		// Opt-in credit (Settings > General, off by default). PHP sends
		// cfg.credit only when the site owner has turned it on.
		if ( cfg.credit && cfg.credit.url ) {
			var credit = el( 'div', { class: 'oa-credit' } );
			credit.appendChild( document.createTextNode( '© ' + cfg.credit.label + ' ' ) );
			credit.appendChild( el( 'a', {
				class: 'oa-credit-link',
				href: cfg.credit.url,
				target: '_blank',
				rel: 'noopener noreferrer',
				text: 'Oversight'
			} ) );
			footerChildren.push( credit );
		}
		body.appendChild( el( 'div', { class: 'oa-panel-footer' }, footerChildren ) );

		var closeBtn = el( 'button', { type: 'button', class: 'oa-close', 'aria-label': t.close || 'Close', html: '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg>' } );
		closeBtn.addEventListener( 'click', closePanel );
		var header = el( 'div', { class: 'oa-panel-header' }, [
			el( 'h2', { id: 'oa-panel-title', class: 'oa-panel-title', text: t.title || 'Accessibility menu' } ),
			closeBtn
		] );

		panel = el( 'div', {
			id: 'oa-panel',
			class: 'oa-panel',
			role: 'dialog',
			'aria-modal': 'true',
			'aria-labelledby': 'oa-panel-title',
			hidden: 'hidden'
		}, [ header, body ] );

		return panel;
	}

	// -----------------------------------------------------------------------
	// Open / close + focus trap.
	// -----------------------------------------------------------------------
	function openPanel() {
		panel.hidden = false;
		root.classList.add( 'oa-panel-open' );
		toggleBtn.setAttribute( 'aria-expanded', 'true' );
		document.addEventListener( 'keydown', onKeydown, true );
		var first = panel.querySelector( 'button, a, [tabindex]' );
		if ( first ) { first.focus(); }
	}

	function closePanel() {
		panel.hidden = true;
		root.classList.remove( 'oa-panel-open' );
		toggleBtn.setAttribute( 'aria-expanded', 'false' );
		document.removeEventListener( 'keydown', onKeydown, true );
		toggleBtn.focus();
	}

	function onKeydown( e ) {
		if ( e.key === 'Escape' ) {
			e.preventDefault();
			closePanel();
			return;
		}
		if ( e.key === 'Tab' ) {
			var focusables = panel.querySelectorAll( 'button, a[href], input, select, [tabindex]:not([tabindex="-1"])' );
			if ( ! focusables.length ) { return; }
			var first = focusables[ 0 ];
			var last = focusables[ focusables.length - 1 ];
			if ( e.shiftKey && document.activeElement === first ) {
				e.preventDefault();
				last.focus();
			} else if ( ! e.shiftKey && document.activeElement === last ) {
				e.preventDefault();
				first.focus();
			}
		}
	}

	// -----------------------------------------------------------------------
	// Init.
	// -----------------------------------------------------------------------
	function init() {
		var w = cfg.widget;
		var container = el( 'div', {
			class: 'oa-widget oa-pos-' + w.position + ( cfg.rtl ? ' oa-rtl' : '' ) + ( w.showOnMobile ? '' : ' oa-hide-mobile' )
		} );
		widgetContainer = container;
		container.style.setProperty( '--oa-accent', w.color );
		container.style.setProperty( '--oa-offset-x', w.offsetX + 'px' );
		container.style.setProperty( '--oa-offset-y', w.offsetY + 'px' );

		container.appendChild( buildToggle() );
		container.appendChild( buildPanel() );
		mount.appendChild( container );

		apply();
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
