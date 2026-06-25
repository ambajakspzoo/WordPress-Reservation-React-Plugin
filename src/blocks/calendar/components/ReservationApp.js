import { __ } from '@wordpress/i18n';
import { useState, useEffect, useCallback } from '@wordpress/element';
import ReservationCalendar from './ReservationCalendar';
import ItemPicker from './ItemPicker';
import {
	fetchSettings,
	fetchItems,
	fetchItemConfig,
	fetchAvailability,
	fetchSlots,
	createBooking,
	getSettings,
} from '../api';
import { sanitizePhone, getBookingSuccessMessage } from '../utils';

const MONTH_NAMES = [
	__( 'January', 'reservation' ),
	__( 'February', 'reservation' ),
	__( 'March', 'reservation' ),
	__( 'April', 'reservation' ),
	__( 'May', 'reservation' ),
	__( 'June', 'reservation' ),
	__( 'July', 'reservation' ),
	__( 'August', 'reservation' ),
	__( 'September', 'reservation' ),
	__( 'October', 'reservation' ),
	__( 'November', 'reservation' ),
	__( 'December', 'reservation' ),
];

export default function ReservationApp( { isEditor = false, presetItemId = 0 } ) {
	const today = new Date();
	const [ globalSettings, setGlobalSettings ] = useState( getSettings() );
	const [ itemConfig, setItemConfig ] = useState( null );
	const [ items, setItems ] = useState( [] );
	const [ selectedItem, setSelectedItem ] = useState( null );
	const [ year, setYear ] = useState( today.getFullYear() );
	const [ month, setMonth ] = useState( today.getMonth() + 1 );
	const [ availableDates, setAvailableDates ] = useState( [] );
	const [ selectedDate, setSelectedDate ] = useState( null );
	const [ duration, setDuration ] = useState( null );
	const [ slots, setSlots ] = useState( [] );
	const [ selectedSlot, setSelectedSlot ] = useState( null );
	const [ form, setForm ] = useState( { name: '', email: '', phone: '' } );
	const [ loading, setLoading ] = useState( true );
	const [ slotsLoading, setSlotsLoading ] = useState( false );
	const [ submitting, setSubmitting ] = useState( false );
	const [ error, setError ] = useState( null );
	const [ success, setSuccess ] = useState( null );

	useEffect( () => {
		let cancelled = false;

		async function load() {
			setLoading( true );
			setError( null );

			try {
				const settingsData = getSettings() || await fetchSettings();
				const itemsData = await fetchItems();

				if ( cancelled ) {
					return;
				}

				setGlobalSettings( settingsData );
				setItems( itemsData );

				if ( presetItemId ) {
					const preset = itemsData.find( ( item ) => item.id === presetItemId );
					if ( preset ) {
						setSelectedItem( preset );
					}
				}
			} catch ( err ) {
				if ( ! cancelled ) {
					setError( err.message );
				}
			} finally {
				if ( ! cancelled ) {
					setLoading( false );
				}
			}
		}

		load();

		return () => {
			cancelled = true;
		};
	}, [ presetItemId ] );

	useEffect( () => {
		if ( ! selectedItem ) {
			setItemConfig( null );
			setDuration( null );
			return;
		}

		let cancelled = false;

		fetchItemConfig( selectedItem.id )
			.then( ( config ) => {
				if ( ! cancelled ) {
					setItemConfig( config );
					setDuration( config.default_duration );
					setSelectedDate( null );
					setSelectedSlot( null );
				}
			} )
			.catch( ( err ) => {
				if ( ! cancelled ) {
					setError( err.message );
					setItemConfig( null );
				}
			} );

		return () => {
			cancelled = true;
		};
	}, [ selectedItem ] );

	const loadAvailability = useCallback( async () => {
		if ( ! itemConfig || ! selectedItem || isEditor ) {
			return;
		}

		setError( null );
		try {
			const data = await fetchAvailability( year, month, selectedItem.id );
			setAvailableDates( data.dates || [] );
		} catch ( err ) {
			setError( err.message );
			setAvailableDates( [] );
		}
	}, [ year, month, itemConfig, selectedItem, isEditor ] );

	useEffect( () => {
		loadAvailability();
	}, [ loadAvailability ] );

	useEffect( () => {
		if ( ! selectedDate || ! duration || ! selectedItem || isEditor ) {
			setSlots( [] );
			return;
		}

		let cancelled = false;
		setSlotsLoading( true );
		setSelectedSlot( null );
		setError( null );

		fetchSlots( selectedDate, duration, selectedItem.id )
			.then( ( data ) => {
				if ( ! cancelled ) {
					setSlots( data.slots || [] );
				}
			} )
			.catch( ( err ) => {
				if ( ! cancelled ) {
					setError( err.message );
					setSlots( [] );
				}
			} )
			.finally( () => {
				if ( ! cancelled ) {
					setSlotsLoading( false );
				}
			} );

		return () => {
			cancelled = true;
		};
	}, [ selectedDate, duration, selectedItem, isEditor ] );

	function handleItemSelect( item ) {
		setSelectedItem( item );
		setSelectedDate( null );
		setSelectedSlot( null );
		setSuccess( null );
	}

	function handleMonthChange( newYear, newMonth ) {
		setYear( newYear );
		setMonth( newMonth );
		setSelectedDate( null );
		setSelectedSlot( null );
	}

	function handleDateSelect( date ) {
		setSelectedDate( date );
		setSelectedSlot( null );
		setSuccess( null );
	}

	function handleFormChange( field, value ) {
		if ( field === 'phone' ) {
			value = sanitizePhone( value );
		}
		setForm( ( prev ) => ( { ...prev, [ field ]: value } ) );
	}

	async function handleSubmit( event ) {
		event.preventDefault();

		if ( isEditor || ! selectedSlot || ! selectedItem ) {
			return;
		}

		setSubmitting( true );
		setError( null );
		setSuccess( null );

		try {
			const result = await createBooking( {
				item_id: selectedItem.id,
				name: form.name,
				email: form.email,
				phone: form.phone,
				date: selectedDate,
				start_time: selectedSlot.start,
				duration,
			} );
			setSuccess(
				getBookingSuccessMessage(
					result,
					globalSettings?.verification_timeout_minutes
				)
			);
			setForm( { name: '', email: '', phone: '' } );
			setSelectedDate( null );
			setSelectedSlot( null );
			loadAvailability();
		} catch ( err ) {
			setError( err.message );
		} finally {
			setSubmitting( false );
		}
	}

	if ( loading ) {
		return <p className="rvn-calendar__loading">{ __( 'Loading…', 'reservation' ) }</p>;
	}

	if ( ! globalSettings ) {
		return (
			<p className="rvn-calendar__error">
				{ __( 'Reservation settings could not be loaded.', 'reservation' ) }
			</p>
		);
	}

	const durationOptions = itemConfig?.duration_options || [];

	return (
		<div className="rvn-calendar">
			{ isEditor && (
				<p className="rvn-calendar__editor-note">
					{ __( 'Preview: visitors pick an item, then choose a date and time on the front end.', 'reservation' ) }
				</p>
			) }

			{ ! selectedItem && (
				<ItemPicker
					items={ items }
					selectedItem={ selectedItem }
					onSelect={ handleItemSelect }
					isEditor={ isEditor }
				/>
			) }

			{ selectedItem && (
				<>
					<div className="rvn-calendar__selected-item">
						<strong>{ selectedItem.title }</strong>
						{ ! presetItemId && (
							<button
								type="button"
								className="rvn-calendar__change-item"
								onClick={ () => {
									setSelectedItem( null );
									setItemConfig( null );
								} }
								disabled={ isEditor }
							>
								{ __( 'Change item', 'reservation' ) }
							</button>
						) }
					</div>

					{ ! itemConfig && (
						<p className="rvn-calendar__loading">{ __( 'Loading item settings…', 'reservation' ) }</p>
					) }

					{ itemConfig && (
					<div className="rvn-calendar__layout">
						<div className="rvn-calendar__picker">
							<ReservationCalendar
								year={ year }
								month={ month }
								monthName={ MONTH_NAMES[ month - 1 ] }
								availableDates={ isEditor ? [] : availableDates }
								selectedDate={ selectedDate }
								onMonthChange={ handleMonthChange }
								onDateSelect={ handleDateSelect }
								isEditor={ isEditor }
							/>
						</div>

						<div className="rvn-calendar__details">
							<div className="rvn-calendar__duration">
								<label htmlFor="rvn-duration">{ __( 'Duration', 'reservation' ) }</label>
								<select
									id="rvn-duration"
									value={ duration || '' }
									onChange={ ( e ) => {
										setDuration( e.target.value );
										setSelectedSlot( null );
									} }
									disabled={ isEditor }
								>
									{ durationOptions.map( ( opt ) => (
										<option key={ opt.value } value={ opt.value }>
											{ opt.label }
										</option>
									) ) }
								</select>
							</div>

							{ selectedDate && (
								<div className="rvn-calendar__slots">
									<h3>
										{ __( 'Available times', 'reservation' ) }
										<span className="rvn-calendar__selected-date">{ selectedDate }</span>
									</h3>

									{ slotsLoading && (
										<p className="rvn-calendar__loading">{ __( 'Loading slots…', 'reservation' ) }</p>
									) }

									{ ! slotsLoading && slots.length === 0 && (
										<p className="rvn-calendar__empty">
											{ __( 'No available slots for this date.', 'reservation' ) }
										</p>
									) }

									{ ! slotsLoading && slots.length > 0 && (
										<div className="rvn-calendar__slot-grid" role="listbox" aria-label={ __( 'Time slots', 'reservation' ) }>
											{ slots.map( ( slot ) => {
												const label = slot.start === slot.end
													? slot.start
													: `${ slot.start } – ${ slot.end }`;
												const isSelected = selectedSlot?.start === slot.start;

												return (
													<button
														key={ slot.start }
														type="button"
														role="option"
														aria-selected={ isSelected }
														className={ `rvn-calendar__slot${ isSelected ? ' is-selected' : '' }` }
														onClick={ () => setSelectedSlot( slot ) }
														disabled={ isEditor }
													>
														{ label }
													</button>
												);
											} ) }
										</div>
									) }
								</div>
							) }

							{ selectedSlot && ! isEditor && (
								<form className="rvn-calendar__form" onSubmit={ handleSubmit }>
									<h3>{ __( 'Your details', 'reservation' ) }</h3>

									<label>
										{ __( 'Name', 'reservation' ) }
										<input
											type="text"
											value={ form.name }
											onChange={ ( e ) => handleFormChange( 'name', e.target.value ) }
											required
										/>
									</label>

									<label>
										{ __( 'Email', 'reservation' ) }
										<input
											type="email"
											value={ form.email }
											onChange={ ( e ) => handleFormChange( 'email', e.target.value ) }
											required
										/>
									</label>

									<label>
										{ __( 'Phone', 'reservation' ) }
										<input
											type="tel"
											inputMode="numeric"
											pattern="[0-9]+"
											value={ form.phone }
											onChange={ ( e ) => handleFormChange( 'phone', e.target.value ) }
											required
										/>
									</label>

									<button
										type="submit"
										className="rvn-calendar__submit"
										disabled={ submitting }
									>
										{ submitting
											? __( 'Booking…', 'reservation' )
											: __( 'Confirm reservation', 'reservation' ) }
									</button>
								</form>
							) }

					{ error && <p className="rvn-calendar__error" role="alert">{ error }</p> }
					{ success && <p className="rvn-calendar__success" role="status">{ success }</p> }
					</div>
					</div>
					) }
				</>
			) }
		</div>
	);
}
