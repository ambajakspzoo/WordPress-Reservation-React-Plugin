import {
	getSettings,
	fetchSettings,
	createBooking,
} from '../api';

describe( 'api', () => {
	const originalConfig = window.reservationConfig;

	afterEach( () => {
		window.reservationConfig = originalConfig;
		global.fetch = undefined;
	} );

	describe( 'getSettings', () => {
		it( 'returns settings from window config', () => {
			window.reservationConfig = {
				settings: {
					verification_timeout_minutes: 45,
				},
			};

			expect( getSettings() ).toEqual( {
				verification_timeout_minutes: 45,
			} );
		} );

		it( 'returns null when config is missing', () => {
			window.reservationConfig = {};
			expect( getSettings() ).toBeNull();
		} );
	} );

	describe( 'fetchSettings', () => {
		it( 'loads settings from REST API', async () => {
			const settings = {
				max_advance_days: 30,
				min_advance_hours: 2,
				verification_timeout_minutes: 30,
			};

			global.fetch = jest.fn().mockResolvedValue( {
				ok: true,
				json: () => Promise.resolve( settings ),
			} );

			await expect( fetchSettings() ).resolves.toEqual( settings );
			expect( global.fetch ).toHaveBeenCalledWith(
				'/wp-json/reservation/v1/settings'
			);
		} );
	} );

	describe( 'createBooking', () => {
		it( 'returns pending verification response on success', async () => {
			const response = {
				success: true,
				id: 42,
				pending: true,
				message: 'Check your email to verify your reservation within 30 minutes.',
			};

			global.fetch = jest.fn().mockResolvedValue( {
				ok: true,
				json: () => Promise.resolve( response ),
			} );

			window.reservationConfig = { nonce: 'test-nonce' };

			await expect(
				createBooking( {
					item_id: 1,
					name: 'Jane',
					email: 'jane@example.com',
					phone: '5551234',
					date: '2026-06-23',
					start_time: '10:00',
					duration: '60',
				} )
			).resolves.toEqual( response );

			expect( global.fetch ).toHaveBeenCalledWith(
				'/wp-json/reservation/v1/book',
				expect.objectContaining( {
					method: 'POST',
					headers: expect.objectContaining( {
						'X-WP-Nonce': 'test-nonce',
					} ),
				} )
			);
		} );

		it( 'throws API error message on failure', async () => {
			global.fetch = jest.fn().mockResolvedValue( {
				ok: false,
				json: () =>
					Promise.resolve( { message: 'Slot no longer available.' } ),
			} );

			await expect(
				createBooking( { item_id: 1 } )
			).rejects.toThrow( 'Slot no longer available.' );
		} );
	} );
} );
