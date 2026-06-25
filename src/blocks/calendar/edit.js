import { __ } from '@wordpress/i18n';
import { useBlockProps, RichText, InspectorControls } from '@wordpress/block-editor';
import { PanelBody, SelectControl } from '@wordpress/components';
import { useState, useEffect } from '@wordpress/element';
import ReservationApp from './components/ReservationApp';
import { fetchItems } from './api';

export default function Edit( { attributes, setAttributes } ) {
	const { title, intro, itemId } = attributes;
	const [ itemOptions, setItemOptions ] = useState( [
		{ label: __( 'Show all items', 'reservation' ), value: 0 },
	] );
	const blockProps = useBlockProps( { className: 'rvn-calendar-block' } );

	useEffect( () => {
		fetchItems()
			.then( ( items ) => {
				setItemOptions( [
					{ label: __( 'Show all items', 'reservation' ), value: 0 },
					...items.map( ( item ) => ( {
						label: item.title,
						value: item.id,
					} ) ),
				] );
			} )
			.catch( () => {
				setItemOptions( [ { label: __( 'Show all items', 'reservation' ), value: 0 } ] );
			} );
	}, [] );

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Reservation settings', 'reservation' ) }>
					<SelectControl
						label={ __( 'Pre-selected item', 'reservation' ) }
						help={ __(
							'Optionally lock the block to one item, or let visitors choose.',
							'reservation'
						) }
						value={ itemId || 0 }
						options={ itemOptions }
						onChange={ ( value ) =>
							setAttributes( { itemId: parseInt( value, 10 ) || 0 } )
						}
					/>
				</PanelBody>
			</InspectorControls>

			<div { ...blockProps }>
				<RichText
					tagName="h2"
					className="rvn-calendar__title"
					value={ title }
					onChange={ ( value ) => setAttributes( { title: value } ) }
					placeholder={ __( 'Reservation title', 'reservation' ) }
				/>
				<RichText
					tagName="p"
					className="rvn-calendar__intro"
					value={ intro }
					onChange={ ( value ) => setAttributes( { intro: value } ) }
					placeholder={ __( 'Short intro text', 'reservation' ) }
				/>
				<ReservationApp isEditor presetItemId={ itemId || 0 } />
			</div>
		</>
	);
}
