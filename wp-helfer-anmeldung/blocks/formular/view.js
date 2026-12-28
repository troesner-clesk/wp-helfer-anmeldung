/**
 * Anmeldeformular auf der Website.
 *
 * Baut alles mit Textknoten und Attributen auf, nie mit innerHTML: Bezeichnungen aus den Einstellungen bleiben Text.
 */
( function () {
	'use strict';

	/**
	 * Element anlegen. Eigenschaften mit „on“ sind Ereignisse, false und null entfallen, Texte werden Textknoten.
	 */
	function h( tag, props, ...children ) {
		const node = document.createElement( tag );
		Object.entries( props || {} ).forEach( ( [ key, value ] ) => {
			if ( key.startsWith( 'on' ) ) {
				node.addEventListener( key.slice( 2 ), value );
			} else if ( value !== false && value !== null ) {
				node.setAttribute( key, value === true ? '' : value );
			}
		} );
		node.append( ...children.flat().filter( ( child ) => child !== null && child !== false && child !== '' ) );
		return node;
	}

	/**
	 * Platzhalter %s, %d, %1$d … der Reihe nach ersetzen.
	 */
	function fill( text, ...values ) {
		let next = 0;
		return text.replace( /%(?:(\d+)\$)?[sd]/g, ( match, position ) => values[ position ? position - 1 : next++ ] );
	}

	/**
	 * Beginn und Ende eines Zeitslots in Minuten. Ein Ende vor dem Beginn zählt zum Folgetag.
	 */
	function range( slot ) {
		const [ start, end ] = slot.split( '-' ).map( ( time ) => {
			const [ hours, minutes ] = time.split( ':' ).map( Number );
			return hours * 60 + minutes;
		} );
		return [ start, end > start ? end : end + 1440 ];
	}

	/**
	 * Überschneidung zweier Zeitslots, wie Helfer_Anmeldung_Services::overlap(): auch um einen Tag versetzt vergleichen.
	 */
	function overlap( a, b ) {
		const [ startA, endA ] = range( a );
		const [ startB, endB ] = range( b );
		return [ -1440, 0, 1440 ].some( ( shift ) => startA < endB + shift && startB + shift < endA );
	}

	/**
	 * Zufällige Kennung eines Versuchs. Schickt das Formular ihn nach einem Verbindungsabbruch noch einmal, erkennt der
	 * Server die Wiederholung.
	 */
	function newAttempt() {
		return Array.from( crypto.getRandomValues( new Uint8Array( 16 ) ), ( byte ) => byte.toString( 16 ).padStart( 2, '0' ) ).join( '' );
	}

	let forms = 0;

	function start( root ) {
		const { url, privacy, texts, labels } = JSON.parse( root.dataset.helferAnmeldung );
		const prefix = 'helfer-anmeldung-' + ++forms + '-';
		const chosen = new Map();
		let nonce = '';
		let attempt = newAttempt();
		let buttons = [];

		const offers = h( 'div', { class: 'helfer-anmeldung-offers' } );
		const summary = h( 'div', { class: 'helfer-anmeldung-summary', hidden: true } );
		const message = h( 'div', { class: 'helfer-anmeldung-message', tabindex: '-1', hidden: true } );
		const submit = h( 'button', { type: 'submit', class: 'helfer-anmeldung-submit' }, labels.submit );
		const form = h(
			'form',
			{ class: 'helfer-anmeldung-form', hidden: true, onsubmit: send },
			h( 'h2', { class: 'helfer-anmeldung-title' }, texts.form ),
			summary,
			field( 'name', 'text', labels.name, { required: true, maxlength: 150, autocomplete: 'name' } ),
			field( 'email', 'email', labels.email, { maxlength: 150, autocomplete: 'email' } ),
			field( 'phone', 'tel', labels.phone, { maxlength: 40, autocomplete: 'tel' } ),
			h( 'div', { class: 'helfer-anmeldung-trap', 'aria-hidden': 'true' }, field( 'helfer_anmeldung_leer', 'text', labels.empty, { tabindex: '-1', autocomplete: 'off' } ) ),
			privacy ? h( 'p', { class: 'helfer-anmeldung-note' }, h( 'a', { href: privacy, target: '_blank', rel: 'noopener' }, labels.privacy ) ) : null,
			submit
		);

		function field( name, type, label, props ) {
			return h( 'p', { class: 'helfer-anmeldung-field' }, h( 'label', { for: prefix + name }, label ), h( 'input', { id: prefix + name, name, type, ...props } ) );
		}

		/**
		 * Auswahlknopf für einen Dienst.
		 */
		function choice( service, className, full, label, ...content ) {
			const button = h(
				'button',
				{
					type: 'button',
					class: className,
					'aria-label': label,
					'aria-pressed': 'false',
					onclick() {
						if ( chosen.has( service.id ) ) {
							chosen.delete( service.id );
						} else {
							chosen.set( service.id, service );
						}
						refresh();
					},
				},
				...content
			);
			buttons.push( { button, service, full } );
			return button;
		}

		function dayList( title, days ) {
			return h(
				'section',
				{ class: 'helfer-anmeldung-section' },
				h( 'h2', { class: 'helfer-anmeldung-title' }, title ),
				h(
					'div',
					{ class: 'helfer-anmeldung-days' },
					days.map( ( day ) => choice( day, 'helfer-anmeldung-day', false, day.label, h( 'strong', null, day.day ), day.hint ? h( 'span', null, day.hint ) : null ) )
				)
			);
		}

		function cell( service, slot ) {
			const free = service.limit - service.count;
			const full = service.limit > 0 && free <= 0;
			let state = 'open';
			let badge = labels.unlimited;
			if ( service.limit > 0 ) {
				state = full ? 'full' : free === 1 ? 'last' : 'free';
				badge = full ? labels.full : fill( labels.free, free );
			}
			const count = service.limit > 0 ? fill( labels.taken, service.count, service.limit ) : fill( labels.registered, service.count );
			return h(
				'td',
				null,
				choice(
					service,
					'helfer-anmeldung-cell',
					full,
					service.label + ': ' + badge + ', ' + count,
					h( 'span', { class: 'helfer-anmeldung-cell-slot' }, slot ),
					h( 'span', { class: 'helfer-anmeldung-badge helfer-anmeldung-badge-' + state }, badge ),
					h( 'small', null, count )
				)
			);
		}

		function grid( data ) {
			return h(
				'section',
				{ class: 'helfer-anmeldung-section' },
				h( 'h2', { class: 'helfer-anmeldung-title' }, texts.event + ( data.date ? ', ' + data.date : '' ) ),
				h(
					'div',
					{ class: 'helfer-anmeldung-grid' },
					h(
						'table',
						null,
						h( 'thead', null, h( 'tr', null, h( 'th', { scope: 'col' }, labels.area ), data.slots.map( ( slot ) => h( 'th', { scope: 'col' }, slot ) ) ) ),
						h(
							'tbody',
							null,
							data.areas.map( ( area ) =>
								h(
									'tr',
									null,
									h(
										'th',
										{ scope: 'row', style: area.highlight ? 'background:' + area.highlight + ';color:' + area.text : null },
										area.name,
										area.description ? h( 'small', null, area.description ) : null
									),
									area.cells.map( ( service, index ) => cell( service, data.slots[ index ] ) )
								)
							)
						)
					)
				)
			);
		}

		/**
		 * Neue Belegung anzeigen. Was es nicht mehr gibt oder voll ist, fällt aus der Auswahl.
		 */
		function show( data ) {
			nonce = data.nonce;
			buttons = [];
			offers.replaceChildren(
				...[
					data.open ? null : h( 'p', { class: 'helfer-anmeldung-closed' }, texts.closed ),
					data.open && data.aufbau.length ? dayList( texts.aufbau, data.aufbau ) : null,
					data.open && data.abbau.length ? dayList( texts.abbau, data.abbau ) : null,
					data.open && data.areas.length ? grid( data ) : null,
				].filter( Boolean )
			);
			form.hidden = ! data.open;
			const possible = new Set( buttons.filter( ( item ) => ! item.full ).map( ( item ) => item.service.id ) );
			[ ...chosen.keys() ].filter( ( id ) => ! possible.has( id ) ).forEach( ( id ) => chosen.delete( id ) );
			refresh();
		}

		/**
		 * Knöpfe, Zusammenfassung und Absenden an die Auswahl anpassen.
		 */
		function refresh() {
			const slots = [ ...chosen.values() ].filter( ( service ) => service.slot );
			buttons.forEach( ( { button, service, full } ) => {
				const active = chosen.has( service.id );
				const blocked = ! active && ! full && !! service.slot && slots.some( ( other ) => overlap( other.slot, service.slot ) );
				button.setAttribute( 'aria-pressed', String( active ) );
				button.disabled = full || blocked;
				button.title = blocked ? labels.overlap : '';
			} );

			summary.hidden = ! chosen.size;
			summary.replaceChildren(
				h( 'strong', null, fill( labels.selection, chosen.size ) ),
				h(
					'ul',
					null,
					[ ...chosen.values() ].map( ( service ) =>
						h(
							'li',
							null,
							h( 'span', null, service.label ),
							h(
								'button',
								{
									type: 'button',
									'aria-label': fill( labels.remove, service.label ),
									onclick() {
										chosen.delete( service.id );
										refresh();
										( summary.querySelector( 'button' ) || submit ).focus();
									},
								},
								'×'
							)
						)
					)
				)
			);
			submit.textContent = chosen.size > 1 ? fill( labels.submitMany, chosen.size ) : chosen.size ? labels.submitOne : labels.submit;
		}

		function tell( type, ...content ) {
			message.className = 'helfer-anmeldung-message helfer-anmeldung-message-' + type;
			message.replaceChildren( ...content );
			message.hidden = false;
			message.focus( { preventScroll: true } );
			message.scrollIntoView( { block: 'nearest' } );
		}

		async function post() {
			const body = new URLSearchParams( new FormData( form ) );
			body.set( 'action', 'helfer_anmeldung_signup' );
			body.set( 'nonce', nonce );
			body.set( 'attempt', attempt );
			chosen.forEach( ( service, id ) => body.append( 'services[]', id ) );
			return ( await fetch( url, { method: 'POST', body, credentials: 'same-origin' } ) ).json();
		}

		async function send( event ) {
			event.preventDefault();
			if ( ! chosen.size ) {
				tell( 'error', labels.choose );
				return;
			}
			message.hidden = true;
			submit.disabled = true;
			submit.textContent = labels.sending;
			try {
				let answer = await post();
				if ( ! answer.success && answer.data.code === 'nonce' ) {
					nonce = answer.data.nonce;
					answer = await post();
				}
				if ( answer.success ) {
					const name = form.elements.name.value.trim();
					attempt = newAttempt();
					chosen.clear();
					form.reset();
					show( answer.data );
					tell( 'success', h( 'strong', null, fill( labels.thanks, name ) ), h( 'p', null, texts.success ), h( 'ul', null, answer.data.booked.map( ( label ) => h( 'li', null, label ) ) ) );
				} else {
					show( answer.data );
					tell( 'error', answer.data.message );
					// Die Fehler „name“, „email“ und „phone“ heißen wie ihre Felder.
					form.elements[ answer.data.code ]?.focus();
				}
			} catch ( error ) {
				tell( 'error', labels.sendFailed );
			}
			submit.disabled = false;
			refresh();
		}

		fetch( url + '?action=helfer_anmeldung_status', { credentials: 'same-origin', cache: 'no-store' } )
			.then( ( response ) => response.json() )
			.then( ( answer ) => {
				show( answer.data );
				root.replaceChildren( offers, form, message );
			} )
			.catch( () => root.replaceChildren( h( 'p', { class: 'helfer-anmeldung-closed' }, labels.loadFailed ) ) );
	}

	function startAll() {
		document.querySelectorAll( '.helfer-anmeldung[data-helfer-anmeldung]' ).forEach( start );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', startAll );
	} else {
		startAll();
	}
} )();
