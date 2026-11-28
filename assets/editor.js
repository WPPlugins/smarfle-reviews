/* Block editor: the two Smarfle Reviews blocks, drawn by the server (the same renderer as on the page). */
( function ( wp ) {
	'use strict';
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;
	var c = wp.components;
	var SSR = wp.serverSideRender;
	var data = window.smarfleReviews || { services: [], offices: [], connected: false };
	var officeOptions = [ { label: __( 'Every location', 'smarfle-reviews' ), value: '' } ].concat(
		data.offices.map( function ( o ) {
			return { label: o.name, value: o.id };
		} )
	);

	wp.blocks.registerBlockType( 'smarfle/reviews', {
		edit: function ( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			var services = [ { label: __( 'Match the page by itself', 'smarfle-reviews' ), value: '' } ].concat(
				data.services.map( function ( s ) {
					return { label: s.name, value: s.id };
				} )
			);
			return el(
				'div',
				be.useBlockProps(),
				el(
					be.InspectorControls,
					null,
					el(
						c.PanelBody,
						{ title: __( 'Reviews', 'smarfle-reviews' ) },
						el( c.TextControl, { label: __( 'Heading', 'smarfle-reviews' ), value: a.heading, onChange: function ( v ) { set( { heading: v } ); } } ),
						el( c.SelectControl, {
							label: __( 'Layout', 'smarfle-reviews' ),
							value: a.layout,
							options: [
								{ label: __( 'Grid', 'smarfle-reviews' ), value: 'grid' },
								{ label: __( 'Carousel', 'smarfle-reviews' ), value: 'carousel' },
								{ label: __( 'List', 'smarfle-reviews' ), value: 'list' },
							],
							onChange: function ( v ) { set( { layout: v } ); },
						} ),
						el( c.RangeControl, { label: __( 'How many', 'smarfle-reviews' ), value: a.count, min: 1, max: 12, onChange: function ( v ) { set( { count: v } ); } } ),
						el( c.SelectControl, { label: __( 'Service', 'smarfle-reviews' ), help: __( 'By itself, a service page leads with reviews of that service.', 'smarfle-reviews' ), value: a.service, options: services, onChange: function ( v ) { set( { service: v } ); } } ),
						data.offices.length > 1 ? el( c.SelectControl, { label: __( 'Location', 'smarfle-reviews' ), value: a.office, options: officeOptions, onChange: function ( v ) { set( { office: v } ); } } ) : null,
						el( c.SelectControl, {
							label: __( 'Stars', 'smarfle-reviews' ),
							value: String( a.minStars ),
							options: [
								{ label: __( '4 and 5 stars', 'smarfle-reviews' ), value: '4' },
								{ label: __( '5 stars only', 'smarfle-reviews' ), value: '5' },
							],
							onChange: function ( v ) { set( { minStars: parseInt( v, 10 ) } ); },
						} ),
						el( c.ToggleControl, { label: __( 'Reviewer photos', 'smarfle-reviews' ), checked: a.showPhotos, onChange: function ( v ) { set( { showPhotos: v } ); } } ),
						el( c.ToggleControl, { label: __( 'Your replies', 'smarfle-reviews' ), checked: a.showReplies, onChange: function ( v ) { set( { showReplies: v } ); } } ),
						el( c.ToggleControl, { label: __( '"Write a review" button', 'smarfle-reviews' ), checked: a.showWrite, onChange: function ( v ) { set( { showWrite: v } ); } } )
					)
				),
				el( SSR, { block: 'smarfle/reviews', attributes: a } )
			);
		},
		save: function () {
			return null;
		},
	} );

	wp.blocks.registerBlockType( 'smarfle/review-badge', {
		edit: function ( props ) {
			var a = props.attributes;
			return el(
				'div',
				be.useBlockProps(),
				data.offices.length > 1
					? el( be.InspectorControls, null, el( c.PanelBody, { title: __( 'Review badge', 'smarfle-reviews' ) }, el( c.SelectControl, { label: __( 'Location', 'smarfle-reviews' ), value: a.office, options: officeOptions, onChange: function ( v ) { props.setAttributes( { office: v } ); } } ) ) )
					: null,
				el( SSR, { block: 'smarfle/review-badge', attributes: a } )
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp );
