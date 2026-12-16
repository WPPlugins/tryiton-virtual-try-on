/**
 * Editor side of the tryiton/try-on-button block. Plain JS on the wp.* globals, so there is no build step.
 * The preview is rendered on the server by the same callback as the storefront.
 */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var ServerSideRender = wp.serverSideRender;

	wp.blocks.registerBlockType( 'tryiton/try-on-button', {
		edit: function ( props ) {
			return el(
				'div',
				useBlockProps(),
				el( ServerSideRender, {
					block: 'tryiton/try-on-button',
					attributes: props.attributes,
				} )
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp );
