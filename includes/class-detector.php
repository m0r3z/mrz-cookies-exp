<?php
/**
 * Détection des traceurs déjà présents : plugins actifs et HTML de l'accueil.
 *
 * Il ne doit rester qu'une source : le plugin (Consent Mode puis GTM).
 */

namespace Mrzco;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Detector {

	const OPTION     = 'mrzco_scan';
	const SCAN_PARAM = 'mrzco_scan';
	const ACTION     = 'mrzco_scan';

	public function register() {
		// Analyse à chaque enregistrement des réglages.
		add_action( 'add_option_' . Settings::OPTION, array( $this, 'scan' ) );
		add_action( 'update_option_' . Settings::OPTION, array( $this, 'scan' ) );
		add_action( 'admin_post_' . self::ACTION, array( $this, 'handle_scan_request' ) );
	}

	/**
	 * Plugins connus pour poser un traceur ou un autre bandeau.
	 *
	 * @return array Dossier du plugin => libellé et type.
	 */
	private static function known_plugins() {
		return array(
			'google-site-kit'                 => array( 'Site Kit by Google', 'tracker' ),
			'duracelltomi-google-tag-manager' => array( 'GTM4WP', 'tracker' ),
			'pixelyoursite'                   => array( 'PixelYourSite', 'tracker' ),
			'pixelyoursite-pro'               => array( 'PixelYourSite Pro', 'tracker' ),
			'official-facebook-pixel'         => array( 'Meta for WordPress', 'tracker' ),
			'facebook-for-woocommerce'        => array( 'Meta for WooCommerce', 'tracker' ),
			'google-analytics-for-wordpress'  => array( 'MonsterInsights', 'tracker' ),
			'google-analytics-premium'        => array( 'MonsterInsights Pro', 'tracker' ),
			'complianz-gdpr'                  => array( 'Complianz', 'banner' ),
			'complianz-gdpr-premium'          => array( 'Complianz Premium', 'banner' ),
			'cookie-law-info'                 => array( 'CookieYes', 'banner' ),
			'cookie-notice'                   => array( 'Cookie Notice & Compliance', 'banner' ),
			'pressidium-cookie-consent'       => array( 'Pressidium Cookie Consent', 'banner' ),
		);
	}

	/**
	 * Trouvailles parmi les plugins actifs. Calculées à chaque affichage :
	 * c'est une simple lecture d'option.
	 *
	 * @return array Liste de trouvailles (source, id, advice).
	 */
	public static function plugin_findings() {
		$findings = array();
		$known    = self::known_plugins();
		$active   = (array) get_option( 'active_plugins', array() );

		foreach ( $active as $plugin_file ) {
			$folder = dirname( (string) $plugin_file );

			if ( ! isset( $known[ $folder ] ) ) {
				continue;
			}

			list( $label, $type ) = $known[ $folder ];

			$findings[] = array(
				/* translators: %s: plugin name. */
				'source' => sprintf( __( 'Active plugin: %s', 'mrz-cookies-exp' ), $label ),
				'id'     => '',
				'advice' => 'banner' === $type
					? __( 'Another consent banner: deactivate it.', 'mrz-cookies-exp' )
					: __( 'Deactivate it, or turn off the tags it adds. Move the tags into Google Tag Manager.', 'mrz-cookies-exp' ),
			);
		}

		$rank_math_modules = get_option( 'rank_math_modules', array() );

		if ( in_array( 'seo-by-rank-math/rank-math.php', $active, true ) && is_array( $rank_math_modules ) && in_array( 'analytics', $rank_math_modules, true ) ) {
			$findings[] = array(
				'source' => __( 'Rank Math Analytics module', 'mrz-cookies-exp' ),
				'id'     => '',
				'advice' => __( 'Check that it does not install the Google Analytics code (Rank Math > General Settings > Analytics).', 'mrz-cookies-exp' ),
			);
		}

		return $findings;
	}

	/**
	 * Analyse le HTML de l'accueil, vu par un visiteur anonyme, et enregistre
	 * le résultat. Le paramètre ajouté contourne le cache de pages.
	 */
	public function scan() {
		$url      = add_query_arg( self::SCAN_PARAM, time(), home_url( '/' ) );
		$response = wp_remote_get(
			$url,
			array(
				'timeout'   => 15,
				// Même règle que les requêtes en boucle locale de WordPress.
				'sslverify' => apply_filters( 'https_local_ssl_verify', false ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- filtre du cœur de WordPress, utilisé tel quel.
			)
		);

		$result = array(
			'time'     => time(),
			'error'    => '',
			'findings' => array(),
		);

		if ( is_wp_error( $response ) ) {
			$result['error'] = $response->get_error_message();
		} elseif ( 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			/* translators: %d: HTTP status code. */
			$result['error'] = sprintf( __( 'The homepage answered with HTTP status %d.', 'mrz-cookies-exp' ), (int) wp_remote_retrieve_response_code( $response ) );
		} else {
			$result['findings'] = self::analyze_html( wp_remote_retrieve_body( $response ) );
		}

		update_option( self::OPTION, $result, false );
	}

	/**
	 * Cherche les traceurs dans les scripts de la page, hors balisage du plugin.
	 *
	 * @param string $html HTML de la page.
	 * @return array Liste de trouvailles (source, id, advice).
	 */
	public static function analyze_html( $html ) {
		$findings = array();

		if ( ! preg_match_all( '#<script\b([^>]*)>(.*?)</script>#is', (string) $html, $matches, PREG_SET_ORDER ) ) {
			return $findings;
		}

		$scripts = '';
		foreach ( $matches as $match ) {
			if ( false !== stripos( $match[1], 'data-mrzco' ) ) {
				continue;
			}
			$scripts .= $match[1] . "\n" . $match[2] . "\n";
		}

		if ( false !== stripos( $scripts, 'googletagmanager.com/gtm.js' ) || preg_match( '/\bGTM-[A-Z0-9]{4,12}\b/', $scripts ) ) {
			$findings[] = array(
				'source' => __( 'Google Tag Manager loaded by another source (theme or plugin)', 'mrz-cookies-exp' ),
				'id'     => self::ids( '/\bGTM-[A-Z0-9]{4,12}\b/', $scripts ),
				'advice' => __( 'Remove this snippet: the plugin loads your container itself, after the default consent state.', 'mrz-cookies-exp' ),
			);
		}

		if ( false !== stripos( $scripts, 'googletagmanager.com/gtag/js' ) || preg_match( '/\b(?:G|AW)-[A-Z0-9]{6,12}\b/', $scripts ) ) {
			$findings[] = array(
				'source' => __( 'Google tag (gtag.js) added directly', 'mrz-cookies-exp' ),
				'id'     => self::ids( '/\b(?:G|AW)-[A-Z0-9]{6,12}\b/', $scripts ),
				'advice' => __( 'Move this tag into Google Tag Manager, then remove the code.', 'mrz-cookies-exp' ),
			);
		}

		if ( false !== stripos( $scripts, 'connect.facebook.net' ) || false !== strpos( $scripts, 'fbq(' ) ) {
			$findings[] = array(
				'source' => __( 'Meta Pixel added directly', 'mrz-cookies-exp' ),
				'id'     => self::ids( '/fbq\(\s*[\'"]init[\'"]\s*,\s*[\'"](\d{6,20})/', $scripts, 1 ),
				'advice' => __( 'Move the pixel into Google Tag Manager, on the advertising consent trigger only, then remove the code.', 'mrz-cookies-exp' ),
			);
		}

		if ( preg_match( '/[\'"]consent[\'"]\s*,\s*[\'"]default[\'"]/', $scripts ) ) {
			$findings[] = array(
				'source' => __( 'Another default consent state (Consent Mode)', 'mrz-cookies-exp' ),
				'id'     => '',
				'advice' => __( 'Remove the other Consent Mode setup (another banner, Site Kit, theme): the plugin sets it.', 'mrz-cookies-exp' ),
			);
		}

		return $findings;
	}

	/**
	 * Identifiants trouvés, sans doublon, séparés par des virgules.
	 *
	 * @param string $pattern Expression régulière.
	 * @param string $subject Texte analysé.
	 * @param int    $group   Groupe capturé.
	 * @return string
	 */
	private static function ids( $pattern, $subject, $group = 0 ) {
		preg_match_all( $pattern, $subject, $matches );

		return implode( ', ', array_unique( $matches[ $group ] ) );
	}

	/**
	 * Bouton « Analyser » de la page de réglages.
	 */
	public function handle_scan_request() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'mrz-cookies-exp' ), 403 );
		}

		check_admin_referer( self::ACTION );

		$this->scan();

		wp_safe_redirect( admin_url( 'options-general.php?page=' . Settings::PAGE . '#mrzco-detection' ) );
		exit;
	}
}
