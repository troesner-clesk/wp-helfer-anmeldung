/**
 * Block „Helfer-Anmeldung“ im Editor. Ohne Build-Schritt: nutzt die globalen wp.*-Pakete.
 */
( function ( wp ) {
	'use strict';

	const el = wp.element.createElement;
	const { __ } = wp.i18n;

	wp.blocks.registerBlockType( 'helferblock/anmeldung', {
		edit() {
			return el(
				'div',
				wp.blockEditor.useBlockProps(),
				el( wp.components.Placeholder, {
					icon: 'groups',
					label: __( 'Helfer-Anmeldung', 'helferblock' ),
					instructions: __( 'Auf der Website steht hier das Formular mit den freien Plätzen. Tage, Zeitslots und Bereiche werden im Menü „Helfer“ unter „Einstellungen“ gepflegt.', 'helferblock' ),
				} )
			);
		},
		save() {
			return null;
		},
	} );
} )( window.wp );
