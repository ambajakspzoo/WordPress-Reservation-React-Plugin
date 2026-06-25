import { sanitizePhone, getBookingSuccessMessage } from '../utils';

describe( 'sanitizePhone', () => {
	it( 'removes non-digit characters', () => {
		expect( sanitizePhone( '+1 (555) 123-4567' ) ).toBe( '15551234567' );
	});

	it( 'returns empty string for non-numeric input', () => {
		expect( sanitizePhone( 'abc' ) ).toBe( '' );
	});

	it( 'coerces numbers to strings', () => {
		expect( sanitizePhone( 5551234 ) ).toBe( '5551234' );
	} );
} );

describe( 'getBookingSuccessMessage', () => {
	it( 'uses API message when provided', () => {
		const result = {
			pending: true,
			message: 'Check your email within 45 minutes.',
		};

		expect( getBookingSuccessMessage( result ) ).toBe( result.message );
	} );

	it( 'falls back to pending copy with timeout minutes', () => {
		expect(
			getBookingSuccessMessage( { pending: true }, 60 )
		).toContain( '60 minutes' );
	} );

	it( 'returns confirmed copy for non-pending bookings', () => {
		expect( getBookingSuccessMessage( { success: true } ) ).toContain(
			'confirmed'
		);
	} );
} );
