<?php
/**
 * Nettoyage à la désinstallation : supprime les réglages.
 * La table du journal (bloc 4) sera ajoutée ici avec elle.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'mrzco_settings' );
