const defaultConfig = require( '@wordpress/scripts/config/webpack.config' );

module.exports = {
	...defaultConfig,
	entry: {
		'calendar/index': './src/blocks/calendar/index.js',
		'calendar/view': './src/blocks/calendar/view.js',
	},
};
