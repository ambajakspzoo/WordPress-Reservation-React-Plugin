import { __ } from '@wordpress/i18n';

const WEEKDAYS = [
	__( 'Sun', 'reservation' ),
	__( 'Mon', 'reservation' ),
	__( 'Tue', 'reservation' ),
	__( 'Wed', 'reservation' ),
	__( 'Thu', 'reservation' ),
	__( 'Fri', 'reservation' ),
	__( 'Sat', 'reservation' ),
];

function pad( num ) {
	return String( num ).padStart( 2, '0' );
}

function toDateString( year, month, day ) {
	return `${ year }-${ pad( month ) }-${ pad( day ) }`;
}

export default function ReservationCalendar( {
	year,
	month,
	monthName,
	availableDates,
	selectedDate,
	onMonthChange,
	onDateSelect,
	isEditor,
} ) {
	const firstDay = new Date( year, month - 1, 1 ).getDay();
	const daysInMonth = new Date( year, month, 0 ).getDate();
	const today = new Date();
	const todayStr = toDateString( today.getFullYear(), today.getMonth() + 1, today.getDate() );

	const availableSet = new Set( availableDates );

	function prevMonth() {
		if ( month === 1 ) {
			onMonthChange( year - 1, 12 );
		} else {
			onMonthChange( year, month - 1 );
		}
	}

	function nextMonth() {
		if ( month === 12 ) {
			onMonthChange( year + 1, 1 );
		} else {
			onMonthChange( year, month + 1 );
		}
	}

	const cells = [];

	for ( let i = 0; i < firstDay; i++ ) {
		cells.push( <td key={ `empty-${ i }` } className="rvn-calendar__day rvn-calendar__day--empty" /> );
	}

	for ( let day = 1; day <= daysInMonth; day++ ) {
		const dateStr = toDateString( year, month, day );
		const isAvailable = isEditor ? day % 2 === 0 : availableSet.has( dateStr );
		const isSelected = selectedDate === dateStr;
		const isToday = dateStr === todayStr;
		const isPast = dateStr < todayStr;

		let className = 'rvn-calendar__day';
		if ( isAvailable && ! isPast ) {
			className += ' rvn-calendar__day--available';
		}
		if ( isSelected ) {
			className += ' is-selected';
		}
		if ( isToday ) {
			className += ' is-today';
		}
		if ( isPast ) {
			className += ' is-past';
		}

		cells.push(
			<td key={ dateStr } className={ className }>
				<button
					type="button"
					className="rvn-calendar__day-btn"
					disabled={ ! isAvailable || isPast || isEditor }
					onClick={ () => onDateSelect( dateStr ) }
					aria-label={ dateStr }
					aria-pressed={ isSelected }
				>
					{ day }
				</button>
			</td>
		);
	}

	const rows = [];
	for ( let i = 0; i < cells.length; i += 7 ) {
		rows.push(
			<tr key={ `row-${ i }` }>
				{ cells.slice( i, i + 7 ) }
			</tr>
		);
	}

	while ( rows[ rows.length - 1 ].props.children.length < 7 ) {
		const lastRow = rows[ rows.length - 1 ];
		const padded = [ ...lastRow.props.children ];
		padded.push(
			<td key={ `pad-${ padded.length }` } className="rvn-calendar__day rvn-calendar__day--empty" />
		);
		rows[ rows.length - 1 ] = <tr key={ lastRow.key }>{ padded }</tr>;
	}

	return (
		<div className="rvn-calendar__month">
			<div className="rvn-calendar__header">
				<button
					type="button"
					className="rvn-calendar__nav"
					onClick={ prevMonth }
					aria-label={ __( 'Previous month', 'reservation' ) }
				>
					‹
				</button>
				<h3 className="rvn-calendar__month-title">
					{ monthName } { year }
				</h3>
				<button
					type="button"
					className="rvn-calendar__nav"
					onClick={ nextMonth }
					aria-label={ __( 'Next month', 'reservation' ) }
				>
					›
				</button>
			</div>

			<table className="rvn-calendar__table">
				<thead>
					<tr>
						{ WEEKDAYS.map( ( day ) => (
							<th key={ day } scope="col">{ day }</th>
						) ) }
					</tr>
				</thead>
				<tbody>{ rows }</tbody>
			</table>
		</div>
	);
}
