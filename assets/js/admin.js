/**
 * Admin behaviour: a live preview of the robots.txt block and one confirm
 * dialog before the log is emptied.
 *
 * No dependency, no request to anybody. The preview is built from the form
 * itself, with exactly the same rules the PHP side uses.
 */
( function () {
	'use strict';

	var config = window.TheSEOCrawlerlog || {};
	var SIGNALS = [ 'search', 'ai-input', 'ai-train' ];

	/**
	 * Reads the signal matrix out of the form and writes the block.
	 *
	 * @param {HTMLElement} form    The signals form.
	 * @param {HTMLElement} preview The element the text goes into.
	 */
	function renderPreview( form, preview ) {
		var groups = {};
		var order = [];
		var i;

		var fields = form.querySelectorAll( '[name^="theseo_crawlerlog[signals]"]' );

		for ( i = 0; i < fields.length; i++ ) {
			var field = fields[ i ];
			var parts = field.name.match( /\[signals\]\[([^\]]+)\]\[([^\]]+)\]/ );

			if ( ! parts ) {
				continue;
			}

			var group = parts[ 1 ];
			var key = parts[ 2 ];

			if ( ! groups[ group ] ) {
				groups[ group ] = { pairs: [], disallow: false };
				order.push( group );
			}

			if ( key === 'disallow' ) {
				groups[ group ].disallow = field.checked;
				continue;
			}

			if ( SIGNALS.indexOf( key ) === -1 ) {
				continue;
			}

			if ( field.value === 'yes' || field.value === 'no' ) {
				groups[ group ].pairs.push( { key: key, value: field.value } );
			}
		}

		var blocks = [];

		for ( i = 0; i < order.length; i++ ) {
			var name = order[ i ];
			var data = groups[ name ];

			if ( ! data.pairs.length && ! data.disallow ) {
				continue;
			}

			// Keep the three signals in the fixed order, whatever order the
			// browser handed the fields over in.
			data.pairs.sort( function ( a, b ) {
				return SIGNALS.indexOf( a.key ) - SIGNALS.indexOf( b.key );
			} );

			var lines = [ 'User-agent: ' + name ];

			if ( data.pairs.length ) {
				var pairs = data.pairs.map( function ( pair ) {
					return pair.key + '=' + pair.value;
				} );

				lines.push( 'Content-Signal: ' + pairs.join( ', ' ) );
			}

			if ( data.disallow ) {
				lines.push( 'Disallow: /' );
			}

			blocks.push( lines.join( '\n' ) );
		}

		if ( ! blocks.length ) {
			preview.textContent = config.empty || '';
			return;
		}

		preview.textContent = ( config.header || '' ) + blocks.join( '\n\n' ) + '\n';
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		var form = document.getElementById( 'theseo-cl-signals-form' );
		var preview = document.getElementById( 'theseo-cl-preview' );

		if ( form && preview ) {
			renderPreview( form, preview );

			form.addEventListener( 'change', function () {
				renderPreview( form, preview );
			} );
		}

		/* One click selects the whole user agent list, so it can be pasted into
		   the exclusion list of a caching plugin in one go. */
		var agentList = document.getElementById( 'theseo-cl-agentlist' );

		if ( agentList ) {
			agentList.addEventListener( 'click', function () {
				agentList.select();
			} );
		}

		var deleteButton = document.getElementById( 'theseo-cl-delete' );

		if ( deleteButton ) {
			deleteButton.addEventListener( 'click', function ( event ) {
				if ( ! window.confirm( config.confirmDelete || 'Delete everything?' ) ) {
					event.preventDefault();
				}
			} );
		}
	} );
}() );
