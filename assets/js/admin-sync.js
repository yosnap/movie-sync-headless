( function () {
	'use strict';

	document.addEventListener( 'DOMContentLoaded', function () {
		if ( typeof mshSync === 'undefined' ) {
			return;
		}

		var syncBtn    = document.getElementById( 'msh-sync-now' );
		var reviewsBtn = document.getElementById( 'msh-sync-reviews' );
		var cancelBtn  = document.getElementById( 'msh-sync-cancel' );
		var wrap       = document.getElementById( 'msh-progress-wrap' );
		var bar        = document.getElementById( 'msh-progress-bar' );
		var status     = document.getElementById( 'msh-progress-status' );

		var cancelled = false;
		var running   = false;

		function setProgress( page, totalPages, label ) {
			var pct = totalPages > 0 ? Math.min( 100, Math.round( ( page / totalPages ) * 100 ) ) : 0;
			bar.style.width = pct + '%';
			status.textContent = label;
		}

		function runBatch( action, nonceValue, extraParams, page ) {
			if ( cancelled ) {
				return;
			}

			var body = new URLSearchParams();
			body.append( 'action', action );
			body.append( 'nonce', nonceValue );
			body.append( 'page', page );

			Object.keys( extraParams || {} ).forEach( function ( key ) {
				body.append( key, extraParams[ key ] );
			} );

			fetch( mshSync.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
				body: body.toString(),
			} )
				.then( function ( response ) {
					return response.json();
				} )
				.then( function ( json ) {
					if ( ! json.success ) {
						status.textContent = 'Error: ' + ( ( json.data && json.data.message ) || 'desconocido' );
						finish();
						return;
					}

					var data = json.data;
					setProgress( data.page, data.total_pages, 'Página ' + data.page + '/' + data.total_pages + ' — importadas: ' + data.imported + ', actualizadas: ' + data.updated );

					if ( data.complete ) {
						status.textContent += ' — completado.';
						finish();
						return;
					}

					runBatch( action, nonceValue, extraParams, data.page + 1 );
				} )
				.catch( function () {
					status.textContent = 'Error de red; reintentando en 3s…';
					setTimeout( function () {
						if ( ! cancelled ) {
							runBatch( action, nonceValue, extraParams, page );
						}
					}, 3000 );
				} );
		}

		function start( action, nonceValue, extraParams ) {
			if ( running ) {
				return;
			}

			running = true;
			cancelled = false;
			wrap.hidden = false;
			cancelBtn.disabled = false;
			setProgress( 0, 1, 'Iniciando…' );
			runBatch( action, nonceValue, extraParams || {}, 1 );
		}

		function finish() {
			running = false;
			cancelBtn.disabled = true;
		}

		if ( syncBtn ) {
			syncBtn.addEventListener( 'click', function () {
				start( mshSync.syncAction, mshSync.nonce, { source: mshSync.sourceMode } );
			} );
		}

		if ( reviewsBtn ) {
			if ( ! mshSync.reviewsAction ) {
				reviewsBtn.disabled = true;
			} else {
				reviewsBtn.addEventListener( 'click', function () {
					start( mshSync.reviewsAction, mshSync.reviewsNonce, {} );
				} );
			}
		}

		if ( cancelBtn ) {
			cancelBtn.addEventListener( 'click', function () {
				cancelled = true;
				finish();
				status.textContent += ' — cancelado por el usuario.';

				var body = new URLSearchParams();
				body.append( 'action', mshSync.cancelAction );
				body.append( 'nonce', mshSync.nonce );

				fetch( mshSync.ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
					body: body.toString(),
				} );
			} );
		}
	} );
} )();
