<?php
/**
 * Classe principale : démarrage des modules.
 */

namespace Mrzco;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Plugin {

	public function boot() {
		// Traductions livrées dans languages/. Un pack de translate.wordpress.org
		// reste prioritaire s'il existe.
		add_action( 'init', array( $this, 'load_textdomain' ), 1 );

		( new Settings() )->register();
		( new Detector() )->register();
		( new Consent_Log() )->register();
		( new Frontend() )->register();
	}

	public function load_textdomain() {
		load_plugin_textdomain( 'mrz-cookies-exp', false, dirname( MRZCO_BASENAME ) . '/languages' );
	}
}
