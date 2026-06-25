/**
 * Strip non-digit characters from a phone number.
 *
 * @param {string} phone Raw phone input.
 * @return {string} Digits only.
 */
export function sanitizePhone( phone ) {
	return String( phone ).replace( /\D/g, '' );
}

/**
 * Message shown after a successful booking request.
 *
 * @param {object} result Booking API response.
 * @param {number} fallbackMinutes Minutes when API omits timeout.
 * @return {string}
 */
export function getBookingSuccessMessage( result, fallbackMinutes = 30 ) {
	if ( result?.message ) {
		return result.message;
	}

	if ( result?.pending ) {
		return `Check your email to verify your reservation within ${ fallbackMinutes } minutes.`;
	}

	return 'Your reservation has been confirmed!';
}
