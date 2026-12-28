/**
 * Backend: Zeilen hinzufügen und entfernen, Farbe wählen, Rückfrage vor dem Löschen.
 */
( function () {
	'use strict';

	let next = Date.now();

	/**
	 * Rückfrage stellen. Ohne Frage gilt alles als bestätigt.
	 */
	function confirmed( question ) {
		// eslint-disable-next-line no-alert -- bewusste Rückfrage vor dem Löschen.
		return ! question || window.confirm( question );
	}

	document.addEventListener( 'click', ( event ) => {
		const add = event.target.closest( '[data-helferblock-add]' );
		if ( add ) {
			const template = add.parentElement.previousElementSibling;
			const row = document.importNode( template.content, true ).firstElementChild;
			row.querySelectorAll( '[name]' ).forEach( ( field ) => {
				field.name = field.name.replace( '__nr__', next );
			} );
			next++;
			template.previousElementSibling.append( row );
			row.querySelector( 'input:not([type="hidden"])' ).focus();
			return;
		}

		const remove = event.target.closest( '[data-helferblock-remove]' );
		if ( remove && confirmed( remove.dataset.helferblockRemove ) ) {
			remove.closest( '.helferblock-row' ).remove();
		}
	} );

	document.addEventListener( 'input', ( event ) => {
		const row = event.target.closest( '.helferblock-row' );
		if ( ! row ) {
			return;
		}

		const end = row.querySelector( '[data-helferblock-same]' );
		if ( end ) {
			const start = row.querySelector( '[type="time"]' );
			end.setCustomValidity( end.value && end.value === start.value ? end.dataset.helferblockSame : '' );
			return;
		}

		// Farbfeld und Hex-Wert gehören zusammen. Leerer Hex-Wert heißt: keine Farbe.
		if ( event.target.type === 'color' ) {
			row.querySelector( '.helferblock-hex' ).value = event.target.value;
		} else if ( event.target.classList.contains( 'helferblock-hex' ) ) {
			row.querySelector( '[type="color"]' ).value = /^#[0-9a-f]{6}$/i.test( event.target.value ) ? event.target.value : '#ffffff';
		}
	} );

	document.addEventListener( 'submit', ( event ) => {
		if ( ! confirmed( event.target.dataset.confirm ) ) {
			event.preventDefault();
		}
	} );
} )();
