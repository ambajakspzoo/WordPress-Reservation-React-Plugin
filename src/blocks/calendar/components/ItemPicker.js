import { __ } from '@wordpress/i18n';

export default function ItemPicker( { items, selectedItem, onSelect, isEditor } ) {
	if ( ! items.length ) {
		return (
			<p className="rvn-calendar__empty">
				{ __( 'No reservable items found. Add items under Reservations → Items.', 'reservation' ) }
			</p>
		);
	}

	return (
		<div className="rvn-calendar__items">
			<h3>{ __( 'What would you like to reserve?', 'reservation' ) }</h3>
			<div className="rvn-calendar__item-grid">
				{ items.map( ( item ) => {
					const isSelected = selectedItem?.id === item.id;

					return (
						<button
							key={ item.id }
							type="button"
							className={ `rvn-calendar__item-card${ isSelected ? ' is-selected' : '' }` }
							onClick={ () => onSelect( item ) }
							disabled={ isEditor }
						>
							{ item.featured_image_url && (
								<div className="rvn-calendar__item-photo">
									<img src={ item.featured_image_url } alt="" />
								</div>
							) }
							<div className="rvn-calendar__item-body">
								<strong>{ item.title }</strong>
								{ item.excerpt && <p>{ item.excerpt }</p> }
							</div>
						</button>
					);
				} ) }
			</div>
		</div>
	);
}
