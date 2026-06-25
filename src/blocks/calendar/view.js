import { createRoot } from '@wordpress/element';
import domReady from '@wordpress/dom-ready';
import ReservationApp from './components/ReservationApp';

function mountReservationBlocks() {
	const blocks = document.querySelectorAll( '.wp-block-reservation-calendar' );

	blocks.forEach( ( block ) => {
		const mount = block.querySelector( '.rvn-calendar__mount' );
		if ( ! mount || mount.dataset.mounted ) {
			return;
		}

		mount.dataset.mounted = 'true';

		const presetItemId = parseInt( block.dataset.itemId, 10 ) || 0;

		const root = createRoot( mount );
		root.render( <ReservationApp presetItemId={ presetItemId } /> );
	} );
}

domReady( mountReservationBlocks );
