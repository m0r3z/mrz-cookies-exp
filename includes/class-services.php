<?php
/**
 * Catalogue des services et des catégories de consentement.
 */

namespace Mrzco;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Services {

	/**
	 * Services proposés dans les réglages.
	 *
	 * Les cookies servent au nettoyage en cas de retrait : `prefix` efface
	 * tous les cookies dont le nom commence ainsi.
	 *
	 * @return array Identifiant => réglages du service.
	 */
	public static function all() {
		return array(
			'ga4'        => array(
				'label'    => 'Google Analytics 4',
				'category' => 'analytics',
				'cookies'  => array(
					array(
						'name'   => '_ga',
						'prefix' => true,
					),
					array(
						'name'   => '_gid',
						'prefix' => false,
					),
				),
			),
			'google_ads' => array(
				'label'    => 'Google Ads',
				'category' => 'ads',
				'cookies'  => array(
					array(
						'name'   => '_gcl_',
						'prefix' => true,
					),
				),
			),
			'meta_pixel' => array(
				'label'    => 'Meta Pixel',
				'category' => 'ads',
				'cookies'  => array(
					array(
						'name'   => '_fbp',
						'prefix' => false,
					),
					array(
						'name'   => '_fbc',
						'prefix' => false,
					),
				),
			),
		);
	}

	/**
	 * Catégories facultatives, dans l'ordre d'affichage.
	 *
	 * @return array Identifiant => libellés.
	 */
	public static function categories() {
		return array(
			'analytics' => array(
				'title'       => __( 'Audience measurement', 'mrz-cookies-exp' ),
				'purpose'     => _x( 'audience measurement', 'purpose inside a sentence', 'mrz-cookies-exp' ),
				/* translators: %s: list of services, e.g. "Google Analytics 4". */
				'description' => __( 'These cookies help us measure the audience of the site and improve it. Services: %s.', 'mrz-cookies-exp' ),
			),
			'ads'       => array(
				'title'       => __( 'Advertising', 'mrz-cookies-exp' ),
				'purpose'     => _x( 'advertising', 'purpose inside a sentence', 'mrz-cookies-exp' ),
				/* translators: %s: list of services, e.g. "Google Ads and Meta Pixel". */
				'description' => __( 'These cookies help us measure the performance of our ads and show you relevant ads on other sites. Services: %s.', 'mrz-cookies-exp' ),
			),
		);
	}

	/**
	 * Catégories facultatives qui ont au moins un service coché.
	 *
	 * @param string[] $enabled_services Identifiants des services cochés.
	 * @return array Identifiant de catégorie => liste des services (identifiant => réglages).
	 */
	public static function active_categories( $enabled_services ) {
		$services = self::all();
		$active   = array();

		foreach ( array_keys( self::categories() ) as $category ) {
			foreach ( $services as $service_id => $service ) {
				if ( $category === $service['category'] && in_array( $service_id, $enabled_services, true ) ) {
					$active[ $category ][ $service_id ] = $service;
				}
			}
		}

		return $active;
	}
}
