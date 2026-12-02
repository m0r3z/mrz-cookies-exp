<?php
/**
 * Preuve du consentement : un enregistrement par choix du visiteur.
 *
 * Ni IP, ni user agent : un identifiant aléatoire (celui du cookie), la date,
 * la version de la configuration, le choix par catégorie et l'adresse de la
 * page sans paramètres. Conservé 12 mois, puis purgé chaque jour.
 */

namespace Mrzco;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Consent_Log {

	const DB_VERSION       = '1';
	const DB_OPTION        = 'mrzco_db_version';
	const CRON_HOOK        = 'mrzco_purge_log';
	const EXPORT_ACTION    = 'mrzco_export_log';
	const REST_NAMESPACE   = 'mrzco/v1';
	const RATE_TRANSIENT   = 'mrzco_log_rate';
	const RATE_LIMIT       = 120; // Choix enregistrés par minute, pour tout le site.
	const RETENTION_MONTHS = 12;

	public function register() {
		add_action( 'init', array( __CLASS__, 'maybe_install' ) );
		add_action( 'rest_api_init', array( $this, 'register_route' ) );
		add_action( self::CRON_HOOK, array( __CLASS__, 'purge' ) );
		add_action( 'admin_post_' . self::EXPORT_ACTION, array( $this, 'export' ) );
	}

	/**
	 * @return string Nom de la table.
	 */
	public static function table() {
		global $wpdb;

		return $wpdb->prefix . 'mrzco_log';
	}

	/**
	 * Crée ou met à jour la table, et planifie la purge. Appelée à l'activation,
	 * puis à chaque chargement si la version du schéma a changé (mise à jour
	 * du plugin sans réactivation).
	 */
	public static function install() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table   = self::table();
		$charset = $wpdb->get_charset_collate();

		dbDelta(
			"CREATE TABLE {$table} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				consent_id char(36) NOT NULL,
				created_at datetime NOT NULL,
				revision int(10) unsigned NOT NULL,
				analytics tinyint(1) unsigned NOT NULL,
				ads tinyint(1) unsigned NOT NULL,
				url varchar(255) NOT NULL DEFAULT '',
				PRIMARY KEY  (id),
				KEY created_at (created_at),
				KEY consent_id (consent_id)
			) {$charset};"
		);

		update_option( self::DB_OPTION, self::DB_VERSION );

		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON_HOOK );
		}
	}

	public static function maybe_install() {
		if ( self::DB_VERSION !== get_option( self::DB_OPTION ) ) {
			self::install();
		}
	}

	public static function deactivate() {
		wp_clear_scheduled_hook( self::CRON_HOOK );
	}

	/**
	 * Route publique : les pages sont en cache, un nonce y serait périmé.
	 * D'où la validation stricte et la limite de débit.
	 */
	public function register_route() {
		register_rest_route(
			self::REST_NAMESPACE,
			'/log',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'handle_log' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'consent_id' => array(
						'type'              => 'string',
						'required'          => true,
						'validate_callback' => array( __CLASS__, 'is_uuid' ),
					),
					'revision'   => array(
						'type'     => 'integer',
						'required' => true,
						'minimum'  => 1,
					),
					'analytics'  => array(
						'type'     => 'boolean',
						'required' => true,
					),
					'ads'        => array(
						'type'     => 'boolean',
						'required' => true,
					),
					'url'        => array(
						'type'              => 'string',
						'required'          => true,
						'validate_callback' => array( __CLASS__, 'is_site_url' ),
					),
				),
			)
		);
	}

	/**
	 * @param mixed $value Valeur reçue.
	 * @return bool
	 */
	public static function is_uuid( $value ) {
		return is_string( $value ) && 1 === preg_match( '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $value );
	}

	/**
	 * Une page de ce site uniquement.
	 *
	 * @param mixed $value Valeur reçue.
	 * @return bool
	 */
	public static function is_site_url( $value ) {
		if ( ! is_string( $value ) || strlen( $value ) > 2000 ) {
			return false;
		}

		$host = wp_parse_url( $value, PHP_URL_HOST );

		return $host && strtolower( $host ) === strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	}

	/**
	 * @param \WP_REST_Request $request Requête validée.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function handle_log( $request ) {
		global $wpdb;

		$count = (int) get_transient( self::RATE_TRANSIENT );

		if ( $count >= self::RATE_LIMIT ) {
			return new \WP_Error( 'mrzco_rate_limited', 'Too many requests.', array( 'status' => 429 ) );
		}

		set_transient( self::RATE_TRANSIENT, $count + 1, MINUTE_IN_SECONDS );

		// Adresse sans paramètres ni ancre : ils peuvent contenir des données personnelles.
		$parts = wp_parse_url( $request['url'] );
		$url   = $parts['scheme'] . '://' . $parts['host'] . ( isset( $parts['path'] ) ? $parts['path'] : '/' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- table propre au plugin, insertion préparée par $wpdb->insert().
		$inserted = $wpdb->insert(
			self::table(),
			array(
				'consent_id' => strtolower( $request['consent_id'] ),
				'created_at' => current_time( 'mysql', true ),
				'revision'   => (int) $request['revision'],
				'analytics'  => $request['analytics'] ? 1 : 0,
				'ads'        => $request['ads'] ? 1 : 0,
				'url'        => substr( esc_url_raw( $url ), 0, 255 ),
			),
			array( '%s', '%s', '%d', '%d', '%d', '%s' )
		);

		if ( ! $inserted ) {
			return new \WP_Error( 'mrzco_log_failed', 'The choice could not be recorded.', array( 'status' => 500 ) );
		}

		return new \WP_REST_Response( null, 201 );
	}

	/**
	 * Purge quotidienne au-delà de la durée de conservation.
	 */
	public static function purge() {
		global $wpdb;

		$limit = gmdate( 'Y-m-d H:i:s', strtotime( '-' . self::RETENTION_MONTHS . ' months' ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- table propre au plugin, requête préparée.
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE created_at < %s', self::table(), $limit ) );
	}

	/**
	 * @return int Nombre d'enregistrements.
	 */
	public static function count() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- table propre au plugin, requête préparée.
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', self::table() ) );
	}

	/**
	 * Export CSV de tout le journal, par paquets pour ménager la mémoire.
	 */
	public function export() {
		global $wpdb;

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'mrz-cookies-exp' ), 403 );
		}

		check_admin_referer( self::EXPORT_ACTION );

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="mrzco-consent-log-' . gmdate( 'Y-m-d' ) . '.csv"' );

		$output = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- flux de sortie, pas un fichier.
		$yes    = __( 'yes', 'mrz-cookies-exp' );
		$sep    = ';'; // Séparateur attendu par Excel en français.

		// Marque UTF-8 : sans elle, Excel affiche mal les accents.
		fwrite( $output, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- flux de sortie, pas un fichier.
		$no     = __( 'no', 'mrz-cookies-exp' );

		fputcsv(
			$output,
			array(
				__( 'Date (UTC)', 'mrz-cookies-exp' ),
				__( 'Consent ID', 'mrz-cookies-exp' ),
				__( 'Configuration version', 'mrz-cookies-exp' ),
				__( 'Audience measurement', 'mrz-cookies-exp' ),
				__( 'Advertising', 'mrz-cookies-exp' ),
				__( 'Page', 'mrz-cookies-exp' ),
			),
			$sep
		);

		$last_id = 0;

		do {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- table propre au plugin, requête préparée.
			$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE id > %d ORDER BY id LIMIT 1000', self::table(), $last_id ) );

			foreach ( $rows as $row ) {
				fputcsv( $output, array( $row->created_at, $row->consent_id, $row->revision, $row->analytics ? $yes : $no, $row->ads ? $yes : $no, $row->url ), $sep );
				$last_id = (int) $row->id;
			}
		} while ( count( $rows ) === 1000 );

		fclose( $output ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- flux de sortie, pas un fichier.
		exit;
	}
}
