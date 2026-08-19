( function ( wp, config ) {
	if ( ! wp || ! wp.data || ! config ) {
		return;
	}

	var CONTAINERS = [
		{ enabled: config.cart, selector: '.wp-block-woocommerce-cart' },
		{ enabled: config.checkout, selector: '.wp-block-woocommerce-checkout' }
	];

	var lastMessage = null;
	var lastValue = null;

	function target() {
		for ( var i = 0; i < CONTAINERS.length; i++ ) {
			if ( ! CONTAINERS[ i ].enabled ) {
				continue;
			}

			var node = document.querySelector( CONTAINERS[ i ].selector );

			if ( node ) {
				return node;
			}
		}

		return null;
	}

	function holder( parent ) {
		var existing = parent.querySelector( '[data-icxcnika-fsm]' );

		if ( existing ) {
			return existing;
		}

		var box = document.createElement( 'div' );
		box.className = 'icxcnika-fsm';
		box.setAttribute( 'data-icxcnika-fsm', '1' );
		box.innerHTML = '<p class="icxcnika-fsm-text"></p>';
		parent.insertBefore( box, parent.firstChild );

		return box;
	}

	function paint( state ) {
		var parent = target();

		if ( ! parent ) {
			return;
		}

		var box = parent.querySelector( '[data-icxcnika-fsm]' );

		if ( ! state || ! state.active || ! state.message ) {
			if ( box ) {
				box.remove();
				lastMessage = null;
				lastValue = null;
			}

			return;
		}

		var value = Math.min( state.current, state.threshold );

		if ( box && state.message === lastMessage && value === lastValue ) {
			return;
		}

		box = holder( parent );
		box.className = 'icxcnika-fsm' + ( state.reached ? ' is-reached' : '' );
		box.querySelector( '.icxcnika-fsm-text' ).textContent = state.message;

		var bar = box.querySelector( '.icxcnika-fsm-bar' );

		if ( state.show_bar && state.threshold > 0 ) {
			if ( ! bar ) {
				bar = document.createElement( 'progress' );
				bar.className = 'icxcnika-fsm-bar';
				box.appendChild( bar );
			}

			bar.max = state.threshold;
			bar.value = value;
		} else if ( bar ) {
			bar.remove();
		}

		lastMessage = state.message;
		lastValue = value;
	}

	function read() {
		var store = wp.data.select( 'wc/store/cart' );

		if ( ! store || ! store.getCartData ) {
			return null;
		}

		var data = store.getCartData();

		if ( ! data || ! data.extensions ) {
			return null;
		}

		return data.extensions[ config.namespace ] || null;
	}

	wp.data.subscribe( function () {
		paint( read() );
	} );

	document.addEventListener( 'DOMContentLoaded', function () {
		paint( read() );
	} );
}( window.wp, window.icxcnikaFsm ) );
