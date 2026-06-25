( function () {
	const configRoot = document.querySelector( '.rvn-global-config' );
	const modal = document.getElementById( 'rvn-custom-duration-modal' );

	if ( ! configRoot || ! modal ) {
		return;
	}

	const rowsContainer = configRoot.querySelector( '.rvn-custom-durations__rows' );
	const jsonInput = configRoot.querySelector( '.rvn-custom-durations__json' );
	const addButton = configRoot.querySelector( '.rvn-custom-durations__add' );
	const optionKey = configRoot.dataset.optionKey || 'rvn_settings';

	let customDurations = [];
	let enabledCustom = [];

	try {
		customDurations = JSON.parse( configRoot.dataset.custom || '[]' );
	} catch ( e ) {
		customDurations = [];
	}

	try {
		enabledCustom = JSON.parse( configRoot.dataset.enabledCustom || '[]' );
	} catch ( e ) {
		enabledCustom = [];
	}

	function syncJson() {
		jsonInput.value = JSON.stringify( customDurations );
	}

	function isEnabled( id ) {
		return enabledCustom.includes( id );
	}

	function renderRows() {
		rowsContainer.innerHTML = '';

		customDurations.forEach( ( item, index ) => {
			const label = document.createElement( 'label' );
			label.className = 'rvn-duration-option rvn-duration-option--custom';

			const checkbox = document.createElement( 'input' );
			checkbox.type = 'checkbox';
			checkbox.name = optionKey + '[enabled_custom_durations][]';
			checkbox.value = item.id;
			checkbox.checked = isEnabled( item.id );
			checkbox.addEventListener( 'change', () => {
				if ( checkbox.checked ) {
					if ( ! enabledCustom.includes( item.id ) ) {
						enabledCustom.push( item.id );
					}
				} else {
					enabledCustom = enabledCustom.filter( ( id ) => id !== item.id );
				}
			} );

			const text = document.createElement( 'span' );
			text.textContent = item.label + ' (' + item.minutes + ' min)';

			const remove = document.createElement( 'button' );
			remove.type = 'button';
			remove.className = 'button-link-delete rvn-custom-durations__remove';
			remove.textContent = 'Remove';
			remove.addEventListener( 'click', ( event ) => {
				event.preventDefault();
				customDurations.splice( index, 1 );
				enabledCustom = enabledCustom.filter( ( id ) => id !== item.id );
				renderRows();
			} );

			label.appendChild( checkbox );
			label.appendChild( text );
			label.appendChild( remove );
			rowsContainer.appendChild( label );
		} );

		syncJson();
	}

	function openModal() {
		modal.hidden = false;
		modal.querySelector( '.rvn-modal__label' ).value = '';
		modal.querySelector( '.rvn-modal__minutes' ).value = '90';
		modal.querySelector( '.rvn-modal__label' ).focus();
	}

	function closeModal() {
		modal.hidden = true;
	}

	function saveCustom() {
		const label = modal.querySelector( '.rvn-modal__label' ).value.trim();
		const minutes = parseInt( modal.querySelector( '.rvn-modal__minutes' ).value, 10 );

		if ( ! label || Number.isNaN( minutes ) || minutes < 15 || minutes > 1440 ) {
			return;
		}

		const id = 'custom_' + Math.random().toString( 36 ).slice( 2, 10 );
		customDurations.push( { id, label, minutes } );
		enabledCustom.push( id );

		renderRows();
		closeModal();
	}

	addButton.addEventListener( 'click', openModal );
	modal.querySelector( '.rvn-modal__save' ).addEventListener( 'click', saveCustom );
	modal.querySelector( '.rvn-modal__cancel' ).addEventListener( 'click', closeModal );
	modal.querySelector( '.rvn-modal__backdrop' ).addEventListener( 'click', closeModal );

	document.addEventListener( 'keydown', ( event ) => {
		if ( ! modal.hidden && event.key === 'Escape' ) {
			closeModal();
		}
	} );

	renderRows();
} )();
