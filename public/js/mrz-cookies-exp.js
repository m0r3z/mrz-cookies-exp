/**
 * MRZ Cookies Exp : bandeau (cookieconsent v3), mise à jour du Consent Mode,
 * événements pour GTM et les autres scripts, lien de gestion.
 */
( function () {
	'use strict';

	var config = window.mrzcoConfig;
	var CookieConsent = window.CookieConsent;

	// Aperçu ouvert depuis les réglages : le bandeau s'affiche même si le
	// choix est déjà fait, et les clics ne vont pas dans le journal.
	var preview = /[?&]mrzco-preview(=|&|$)/.test( window.location.search );

	if ( ! config || ! CookieConsent ) {
		return;
	}

	// Même forme que le gtag de Google : le Consent Mode exige l'objet arguments.
	function gtag() {
		window.dataLayer = window.dataLayer || [];
		window.dataLayer.push( arguments );
	}

	function escapeRegExp( value ) {
		return value.replace( /[.*+?^${}()|[\]\\]/g, '\\$&' );
	}

	function currentState() {
		return {
			analytics: CookieConsent.acceptedCategory( 'analytics' ),
			ads: CookieConsent.acceptedCategory( 'ads' ),
		};
	}

	// Appelé au premier choix et à chaque modification.
	function onChoice() {
		var state = currentState();

		gtag( 'consent', 'update', {
			analytics_storage: state.analytics ? 'granted' : 'denied',
			ad_storage: state.ads ? 'granted' : 'denied',
			ad_user_data: state.ads ? 'granted' : 'denied',
			ad_personalization: state.ads ? 'granted' : 'denied',
		} );

		window.dataLayer.push( {
			event: 'mrzco_update',
			mrzco_analytics: state.analytics,
			mrzco_ads: state.ads,
		} );

		document.dispatchEvent( new CustomEvent( 'mrzco:change', { detail: state } ) );

		logChoice( state );
	}

	// Preuve du consentement : envoyée même si la page se recharge (keepalive).
	function logChoice( state ) {
		var cookie = CookieConsent.getCookie();

		if ( preview || ! config.logUrl || ! cookie.consentId || ! window.fetch ) {
			return;
		}

		window.fetch( config.logUrl, {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			credentials: 'omit',
			keepalive: true,
			body: JSON.stringify( {
				consent_id: cookie.consentId,
				revision: cookie.revision,
				analytics: state.analytics,
				ads: state.ads,
				url: window.location.origin + window.location.pathname,
			} ),
		} ).catch( function () {} );
	}

	// Catégories : cookies à effacer au retrait, puis rechargement de la page
	// (les scripts déjà chargés ne s'arrêtent pas autrement).
	var categories = {};

	Object.keys( config.categories ).forEach( function ( name ) {
		var category = config.categories[ name ];
		var settings = {
			enabled: !! category.enabled,
			readOnly: !! category.readOnly,
		};

		if ( category.cookies && category.cookies.length ) {
			settings.autoClear = {
				cookies: category.cookies.map( function ( cookie ) {
					return {
						name: cookie.prefix ? new RegExp( '^' + escapeRegExp( cookie.name ) ) : cookie.name,
					};
				} ),
				reloadPage: true,
			};
		}

		categories[ name ] = settings;
	} );

	// Position choisie dans les réglages → mise en page de la librairie.
	var layouts = {
		'bottom-left': { layout: 'box inline', position: 'bottom left' },
		center: { layout: 'box inline', position: 'middle center' },
		bar: { layout: 'bar', position: 'bottom' },
		compact: { layout: 'bar inline', position: 'bottom' },
	};

	// Ordre des boutons : ils sont déplacés dans la page dès que la fenêtre est
	// prête, pour que l'ordre au clavier suive toujours l'ordre affiché.
	// « Personnaliser » (ou « Enregistrer mes choix ») est dans un groupe à part.
	function orderButtons( event ) {
		var modal = event.modal;
		var accept = modal && modal.querySelector( '[data-role="all"]' );
		var reject = modal && modal.querySelector( '[data-role="necessary"]' );
		var other = modal && modal.querySelector( '[data-role="show"], [data-role="save"]' );

		if ( ! accept || ! reject || reject.parentNode !== accept.parentNode ) {
			return;
		}

		accept.parentNode.insertBefore( reject, accept );

		if ( 'customize-first' === config.buttonOrder && other && other.parentNode !== accept.parentNode ) {
			accept.parentNode.parentNode.insertBefore( other.parentNode, accept.parentNode );
		}
	}

	var translations = {};
	translations[ config.language ] = config.texts;

	CookieConsent.run( {
		revision: config.revision,
		cookie: {
			name: config.cookieName,
			expiresAfterDays: 182,
			sameSite: 'Lax',
		},
		// Fond assombri : la page reste inaccessible jusqu'au choix.
		disablePageInteraction: !! config.overlay,
		guiOptions: {
			consentModal: {
				layout: layouts[ config.position ] ? layouts[ config.position ].layout : 'box',
				position: layouts[ config.position ] ? layouts[ config.position ].position : 'bottom left',
				equalWeightButtons: true,
				flipButtons: false,
			},
			preferencesModal: {
				layout: 'box',
				equalWeightButtons: true,
				flipButtons: false,
			},
		},
		categories: categories,
		language: {
			default: config.language,
			translations: translations,
		},
		onFirstConsent: onChoice,
		onChange: onChoice,
		onModalReady: 'accept-first' === config.buttonOrder ? undefined : orderButtons,
	} ).then( function () {
		// run() est asynchrone : afficher l'aperçu une fois la librairie prête.
		if ( preview ) {
			CookieConsent.show( true );
		}
	} );

	// API pour les autres scripts (MRZ Maps, templates GTM…).
	window.mrzCookies = {
		has: function ( category ) {
			return CookieConsent.acceptedCategory( category );
		},
		onChange: function ( callback ) {
			document.addEventListener( 'mrzco:change', function ( event ) {
				callback( event.detail );
			} );
		},
		show: function () {
			CookieConsent.showPreferences();
		},
	};

	// Réouverture : lien de menu « #mrzco », classe « mrzco-open », shortcode [mrzco_manage].
	document.addEventListener( 'click', function ( event ) {
		var trigger = event.target.closest && event.target.closest( 'a[href$="#mrzco"], .mrzco-open' );

		if ( ! trigger ) {
			return;
		}

		event.preventDefault();
		CookieConsent.showPreferences();
	} );
} )();
