( function () {
	'use strict';

	document.addEventListener( 'DOMContentLoaded', function () {
		var button = document.getElementById( 'msh-verify-connection' );
		var result = document.getElementById( 'msh-verify-result' );

		if ( ! button || typeof mshSettings === 'undefined' ) {
			return;
		}

		button.addEventListener( 'click', function () {
			button.disabled = true;
			result.textContent = '…';

			var body = new URLSearchParams();
			body.append( 'action', mshSettings.action );
			body.append( 'nonce', mshSettings.nonce );

			fetch( mshSettings.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
				body: body.toString(),
			} )
				.then( function ( response ) {
					return response.json();
				} )
				.then( function ( json ) {
					result.textContent = ( json.data && json.data.message ) || '';
					result.style.color = json.success ? 'green' : 'crimson';
				} )
				.catch( function () {
					result.textContent = 'Error de red.';
					result.style.color = 'crimson';
				} )
				.finally( function () {
					button.disabled = false;
				} );
		} );
	} );
} )();
