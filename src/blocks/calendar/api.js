function getApiBase() {
	if ( window.reservationConfig?.apiUrl ) {
		return window.reservationConfig.apiUrl.replace( /\/$/, '' );
	}
	return '/wp-json/reservation/v1';
}

function getNonce() {
	return window.reservationConfig?.nonce || '';
}

export function getSettings() {
	if ( window.reservationConfig?.settings ) {
		return window.reservationConfig.settings;
	}
	return null;
}

export async function fetchSettings() {
	const response = await fetch( `${ getApiBase() }/settings` );
	if ( ! response.ok ) {
		throw new Error( 'Failed to load reservation settings.' );
	}
	return response.json();
}

export async function fetchItems() {
	const response = await fetch( `${ getApiBase() }/items` );
	if ( ! response.ok ) {
		throw new Error( 'Failed to load reservation items.' );
	}
	return response.json();
}

export async function fetchItemConfig( itemId ) {
	const response = await fetch( `${ getApiBase() }/items/${ itemId }/config` );
	if ( ! response.ok ) {
		throw new Error( 'Failed to load item settings.' );
	}
	return response.json();
}

export async function fetchAvailability( year, month, itemId ) {
	const params = new URLSearchParams( {
		year: String( year ),
		month: String( month ),
		item_id: String( itemId ),
	} );
	const response = await fetch( `${ getApiBase() }/availability?${ params }` );
	if ( ! response.ok ) {
		throw new Error( 'Failed to load availability.' );
	}
	return response.json();
}

export async function fetchSlots( date, duration, itemId ) {
	const params = new URLSearchParams( {
		date,
		duration,
		item_id: String( itemId ),
	} );
	const response = await fetch( `${ getApiBase() }/slots?${ params }` );
	if ( ! response.ok ) {
		throw new Error( 'Failed to load time slots.' );
	}
	return response.json();
}

export async function createBooking( data ) {
	const response = await fetch( `${ getApiBase() }/book`, {
		method: 'POST',
		headers: {
			'Content-Type': 'application/json',
			'X-WP-Nonce': getNonce(),
		},
		body: JSON.stringify( data ),
	} );

	const result = await response.json();

	if ( ! response.ok ) {
		throw new Error( result.message || 'Booking failed.' );
	}

	return result;
}
