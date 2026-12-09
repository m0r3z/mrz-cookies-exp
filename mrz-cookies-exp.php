<?php
/**
 * Plugin Name:       MRZ Cookies Exp
 * Plugin URI:        https://github.com/m0r3z/mrz-cookies-exp
 * Description:       Lightweight cookie consent banner with Google Consent Mode v2 and Google Tag Manager.
 * Version:           1.0.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Morez.co
 * Author URI:        https://morez.co
 * License:           GPLv3 or later
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain:       mrz-cookies-exp
 * Domain Path:       /languages
 *
 * MRZ Cookies Exp — Copyright (C) 2026 Morez.co <hello@morez.co>
 * "MRZ Cookies Exp" is a trademark of Morez.co. See LICENSE for full terms.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License v3 as published by
 * the Free Software Foundation. See LICENSE for the full license text.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MRZCO_VERSION', '1.0.0' );
define( 'MRZCO_FILE', __FILE__ );
define( 'MRZCO_DIR', plugin_dir_path( __FILE__ ) );
define( 'MRZCO_URL', plugin_dir_url( __FILE__ ) );
define( 'MRZCO_BASENAME', plugin_basename( __FILE__ ) );

require_once MRZCO_DIR . 'includes/class-services.php';
require_once MRZCO_DIR . 'includes/class-settings.php';
require_once MRZCO_DIR . 'includes/class-detector.php';
require_once MRZCO_DIR . 'includes/class-consent-log.php';
require_once MRZCO_DIR . 'includes/class-frontend.php';
require_once MRZCO_DIR . 'includes/class-plugin.php';

register_activation_hook( __FILE__, array( 'Mrzco\\Consent_Log', 'install' ) );
register_deactivation_hook( __FILE__, array( 'Mrzco\\Consent_Log', 'deactivate' ) );

add_action(
	'plugins_loaded',
	static function () {
		( new Mrzco\Plugin() )->boot();
	}
);
