/**
 * Oversight Accessibility — general admin behaviors.
 *
 * Currently: the statement page's source toggle (generate vs. existing page)
 * and a live preview of the front-end toolbar button on the Widget tab.
 * Kept dependency-free (no jQuery).
 *
 * © Oversight
 */
( function () {
	'use strict';

	// Statement page: show the panel for the chosen source.
	var radios = document.querySelectorAll( '.oa-source-radio' );
	if ( ! radios.length ) {
		return;
	}
	var gen = document.querySelector( '.oa-source-generate' );
	var ex = document.querySelector( '.oa-source-existing' );
	var agree = document.getElementById( 'oa-agree' );
	function sync() {
		var val = document.querySelector( '.oa-source-radio:checked' );
		val = val ? val.value : 'generate';
		if ( gen ) { gen.style.display = ( 'generate' === val ) ? '' : 'none'; }
		if ( ex ) { ex.style.display = ( 'existing' === val ) ? '' : 'none'; }
		// The agreement checkbox is only required when generating; drop the
		// requirement in "existing" mode so the hidden field can't block submit.
		if ( agree ) { agree.required = ( 'generate' === val ); }
	}
	radios.forEach( function ( r ) { r.addEventListener( 'change', sync ); } );
	sync();
} )();

( function () {
	'use strict';

	var preview = document.getElementById( 'oa-widget-preview' );
	var btn = document.getElementById( 'oa-preview-btn' );
	if ( ! preview || ! btn ) {
		return;
	}

	// The three toggle-button icons (Font Awesome solid), mirrored from widget.js.
	var ICONS = {
		accessibility: '<path d="M264 88C264 57.1 289.1 32 320 32C350.9 32 376 57.1 376 88C376 118.9 350.9 144 320 144C289.1 144 264 118.9 264 88zM117.1 126.7C126.6 111.8 146.4 107.5 161.3 117L243.2 169.5C266.1 184.2 292.8 192 320 192C347.2 192 373.9 184.2 396.8 169.5L478.7 117C493.6 107.5 513.4 111.8 522.9 126.7C532.4 141.6 528.1 161.4 513.2 170.9L431.3 223.4C421.3 229.8 410.8 235.3 399.9 239.9L399.9 350.2C399.9 368.8 403.2 387.4 409.5 404.9L414.3 418.1L414.3 418.2L461.9 549.1C467.2 563.6 461.3 579.5 448.6 587.3C446.8 588.4 444.8 589.4 442.8 590.1C428.3 595.4 412.4 589.5 404.6 576.8C403.5 575 402.5 573 401.8 571L354.2 440.1L354.2 440C348.9 425.6 335.2 416 319.9 416C304.5 416 290.8 425.6 285.6 440L238.1 570.9C232.4 586.5 215.9 595 200.2 591C199.2 590.7 198.1 590.4 197.1 590C180.5 584 171.9 565.6 178 549L225.6 418.1L230.4 404.8C236.8 387.3 240 368.8 240 350.1L240 239.8C229.1 235.2 218.7 229.7 208.7 223.3L126.8 170.9C111.9 161.4 107.6 141.6 117.1 126.7z"/>',
		wheelchair: '<path d="M519.9 319.8L507 477.1C503.7 517.8 443.1 512.2 446.4 472.2L456.4 349.7L415.3 352C425.4 372.7 431.1 395.9 431.1 420.5C431.1 461.7 415 499.2 388.8 527L349.5 487.7C407.4 424 362.6 320.5 275.5 320.5C249.6 320.5 226 330.4 208.3 346.5L169 307.2C191 286.5 219.1 272.1 250.4 267L325.7 181.3L283.1 156.5L231.5 202.5C201.5 229.3 160.9 184 191 157.1L259 96.4C268.8 87.6 283.1 86.2 294.5 92.8C294.5 92.8 433.8 173.7 434 173.9C450.2 184 454.7 209.9 440.1 226.5L381.7 293L487.8 287.1C506.3 286 521.4 301.5 519.9 319.8zM455 165.8C483.1 165.8 505.9 143 505.9 114.9C505.9 86.8 483.1 64 455 64C426.9 64 404.1 86.8 404.1 114.9C404.1 143 426.9 165.8 455 165.8zM275.6 520.5C195 520.5 148.2 429.9 192.9 364.4L153.2 324.7C132.4 351 120 384.3 120 420.4C120 551.1 270.7 621.8 371.4 542.9L331.7 503.2C315.7 514.1 296.4 520.5 275.6 520.5z"/>',
		eye: '<path d="M320 96C239.2 96 174.5 132.8 127.4 176.6C80.6 220.1 49.3 272 34.4 307.7C31.1 315.6 31.1 324.4 34.4 332.3C49.3 368 80.6 420 127.4 463.4C174.5 507.1 239.2 544 320 544C400.8 544 465.5 507.2 512.6 463.4C559.4 419.9 590.7 368 605.6 332.3C608.9 324.4 608.9 315.6 605.6 307.7C590.7 272 559.4 220 512.6 176.6C465.5 132.9 400.8 96 320 96zM176 320C176 240.5 240.5 176 320 176C399.5 176 464 240.5 464 320C464 399.5 399.5 464 320 464C240.5 464 176 399.5 176 320zM320 256C320 291.3 291.3 320 256 320C244.5 320 233.7 317 224.3 311.6C223.3 322.5 224.2 333.7 227.2 344.8C240.9 396 293.6 426.4 344.8 412.7C396 399 426.4 346.3 412.7 295.1C400.5 249.4 357.2 220.3 311.6 224.3C316.9 233.6 320 244.4 320 256z"/>'
	};
	var iconSel = document.getElementById( 'oa-icon' );
	var colorSel = document.getElementById( 'oa-color' );
	var btnSizeInput = document.getElementById( 'oa-btn-size' );
	var iconSizeInput = document.getElementById( 'oa-icon-size' );

	function num( input, dataAttr, fallback ) {
		var v = input && input.value ? parseInt( input.value, 10 ) : parseInt( preview.getAttribute( dataAttr ), 10 );
		return ( v && v > 0 ) ? v : fallback;
	}

	function render() {
		var icon = ( iconSel && iconSel.value ) || preview.getAttribute( 'data-icon' ) || 'accessibility';
		var color = ( colorSel && colorSel.value ) || preview.getAttribute( 'data-color' ) || '#1d4ed8';
		var btnPx = num( btnSizeInput, 'data-btn-size', 56 );
		var iconPx = num( iconSizeInput, 'data-icon-size', 42 );

		btn.style.width = btnPx + 'px';
		btn.style.height = btnPx + 'px';
		btn.style.background = color;
		btn.innerHTML = '<svg viewBox="0 0 640 640" width="' + iconPx + '" height="' + iconPx + '" fill="currentColor" aria-hidden="true" focusable="false">' + ( ICONS[ icon ] || ICONS.accessibility ) + '</svg>';
	}

	[ iconSel, colorSel, btnSizeInput, iconSizeInput ].forEach( function ( el ) {
		if ( el ) {
			el.addEventListener( 'change', render );
			el.addEventListener( 'input', render );
		}
	} );
	render();
} )();
