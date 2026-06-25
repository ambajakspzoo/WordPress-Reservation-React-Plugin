( function () {
	const configRoot = document.querySelector( '.rvn-item-config' );
	if ( ! configRoot ) {
		return;
	}

	const defaultSelect = configRoot.querySelector( '.rvn-default-duration' );
	const durationCheckboxes = configRoot.querySelectorAll( '.rvn-item-durations input[type="checkbox"]' );

	if ( ! defaultSelect || ! durationCheckboxes.length ) {
		return;
	}

	function rebuildDefaultOptions() {
		const current = defaultSelect.value;
		defaultSelect.innerHTML = '';

		durationCheckboxes.forEach( ( input ) => {
			if ( ! input.checked ) {
				return;
			}

			const option = document.createElement( 'option' );
			option.value = input.value;
			option.textContent = input.parentElement.textContent.trim();
			defaultSelect.appendChild( option );
		} );

		if ( [ ...defaultSelect.options ].some( ( opt ) => opt.value === current ) ) {
			defaultSelect.value = current;
		}
	}

	durationCheckboxes.forEach( ( input ) => {
		input.addEventListener( 'change', rebuildDefaultOptions );
	} );
} )();
