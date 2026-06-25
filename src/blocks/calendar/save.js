import { useBlockProps, RichText } from '@wordpress/block-editor';

export default function save( { attributes } ) {
	const { title, intro, itemId } = attributes;
	const blockProps = useBlockProps.save( {
		className: 'rvn-calendar-block',
		'data-item-id': itemId || 0,
	} );

	return (
		<div { ...blockProps }>
			{ title && (
				<RichText.Content
					tagName="h2"
					className="rvn-calendar__title"
					value={ title }
				/>
			) }
			{ intro && (
				<RichText.Content
					tagName="p"
					className="rvn-calendar__intro"
					value={ intro }
				/>
			) }
			<div className="rvn-calendar__mount" />
		</div>
	);
}
