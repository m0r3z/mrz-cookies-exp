<?php
/**
 * Front : Consent Mode, Google Tag Manager, bandeau et lien de gestion.
 *
 * Rien ne dépend du cookie côté PHP : les pages sont servies en cache,
 * tout se décide dans le navigateur.
 */

namespace Mrzco;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Frontend {

	const COOKIE = 'mrzco_consent';

	public function register() {
		// Priorité 1 : le Consent Mode doit précéder GTM et tout autre tag.
		add_action( 'wp_head', array( $this, 'print_head' ), 1 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
		add_shortcode( 'mrzco_manage', array( $this, 'shortcode_manage' ) );
		add_shortcode( 'mrzco_cookies', array( $this, 'shortcode_cookies' ) );
		add_filter( 'rocket_delay_js_exclusions', array( $this, 'rocket_delay_js_exclusions' ) );
		add_action( 'admin_bar_menu', array( $this, 'admin_bar_order_node' ), 100 );
		add_action( 'wp_footer', array( $this, 'print_order_alert' ) );
	}

	/**
	 * Le contrôle d'ordre ne concerne que les administrateurs, sur le front.
	 * Leurs pages ne sont pas servies depuis le cache.
	 *
	 * @return bool
	 */
	private function checks_order() {
		return ! is_admin() && current_user_can( 'manage_options' );
	}

	/**
	 * Avant notre état par défaut : GTM ou un autre Consent Mode déjà là
	 * veut dire que le Consent Mode du plugin arrive trop tard.
	 */
	private function order_check_script() {
		$messages = array(
			'gtm'     => __( 'MRZ Cookies: Google Tag Manager was loaded before the default consent state. Remove the other Google Tag Manager snippet (theme or plugin).', 'mrz-cookies-exp' ),
			'consent' => __( 'MRZ Cookies: another default consent state was set before the plugin. Remove the other Consent Mode setup.', 'mrz-cookies-exp' ),
		);

		$script = <<<'JS'
( function () {
	var layer = window.dataLayer || [];
	var issue = '';
	if ( window.google_tag_manager || layer.some( function ( entry ) { return entry && entry.event === 'gtm.js'; } ) ) {
		issue = 'gtm';
	} else if ( layer.some( function ( entry ) { return entry && entry[0] === 'consent' && entry[1] === 'default'; } ) ) {
		issue = 'consent';
	}
	if ( issue ) {
		window.mrzcoOrderIssue = issue;
		console.warn( __MESSAGES__[ issue ] );
	}
} )();
JS;

		return str_replace( '__MESSAGES__', wp_json_encode( $messages ), $script );
	}

	/**
	 * Alerte de la barre d'admin, masquée tant que le navigateur n'a rien vu.
	 *
	 * @param \WP_Admin_Bar $admin_bar Barre d'admin.
	 */
	public function admin_bar_order_node( $admin_bar ) {
		if ( ! $this->checks_order() ) {
			return;
		}

		$admin_bar->add_node(
			array(
				'id'    => 'mrzco-order',
				'title' => esc_html__( 'MRZ Cookies: Consent Mode loaded too late', 'mrz-cookies-exp' ),
				'href'  => admin_url( 'options-general.php?page=' . Settings::PAGE . '#mrzco-detection' ),
			)
		);
	}

	public function print_order_alert() {
		if ( ! $this->checks_order() ) {
			return;
		}

		wp_print_inline_script_tag(
			"document.addEventListener( 'DOMContentLoaded', function () { var node = document.getElementById( 'wp-admin-bar-mrzco-order' ); if ( window.mrzcoOrderIssue && node ) { node.classList.add( 'mrzco-visible' ); } } );",
			array( 'data-mrzco' => 'order-alert' )
		);
	}

	/**
	 * Catégories facultatives actives sur le site.
	 *
	 * @return array
	 */
	private function active_categories() {
		return Services::active_categories( Settings::get()['services'] );
	}

	/**
	 * État par défaut du Consent Mode, rattrapage immédiat si un choix valide
	 * est déjà enregistré, puis snippet GTM.
	 */
	public function print_head() {
		$settings = Settings::get();

		$consent_mode = <<<'JS'
window.dataLayer = window.dataLayer || [];
function gtag() { dataLayer.push( arguments ); }
gtag( 'consent', 'default', {
	ad_storage: 'denied',
	ad_user_data: 'denied',
	ad_personalization: 'denied',
	analytics_storage: 'denied',
	functionality_storage: 'granted',
	security_storage: 'granted',
	wait_for_update: 500
} );
gtag( 'set', 'ads_data_redaction', true );
( function () {
	var state = { mrzco_mode: __MODE__, mrzco_analytics: false, mrzco_ads: false };
	var match = document.cookie.match( /(?:^|;\s*)__COOKIE__=([^;]*)/ );
	if ( match ) {
		try {
			var cookie = JSON.parse( decodeURIComponent( match[1] ) );
			if ( cookie && cookie.revision === __REVISION__ && Array.isArray( cookie.categories ) ) {
				state.mrzco_analytics = cookie.categories.indexOf( 'analytics' ) > -1;
				state.mrzco_ads = cookie.categories.indexOf( 'ads' ) > -1;
				gtag( 'consent', 'update', {
					analytics_storage: state.mrzco_analytics ? 'granted' : 'denied',
					ad_storage: state.mrzco_ads ? 'granted' : 'denied',
					ad_user_data: state.mrzco_ads ? 'granted' : 'denied',
					ad_personalization: state.mrzco_ads ? 'granted' : 'denied'
				} );
			}
		} catch ( e ) {}
	}
	dataLayer.push( state );
} )();
JS;

		$consent_mode = str_replace(
			array( '__MODE__', '__COOKIE__', '__REVISION__' ),
			array( wp_json_encode( $settings['consent_mode'] ), self::COOKIE, (string) (int) $settings['revision'] ),
			$consent_mode
		);

		if ( $this->checks_order() ) {
			$consent_mode = $this->order_check_script() . "\n" . $consent_mode;
		}

		wp_print_inline_script_tag(
			$consent_mode,
			array(
				'id'         => 'mrzco-consent-mode',
				'data-mrzco' => 'consent-mode',
			)
		);

		if ( '' === $settings['gtm_id'] ) {
			return;
		}

		// Snippet officiel de Google Tag Manager. Pas de <noscript> : sans
		// JavaScript, aucun consentement ne peut être recueilli.
		$gtm = "(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer'," . wp_json_encode( $settings['gtm_id'] ) . ');';

		wp_print_inline_script_tag(
			$gtm,
			array(
				'id'         => 'mrzco-gtm',
				'data-mrzco' => 'gtm',
			)
		);
	}

	public function enqueue() {
		// La barre d'admin est rendue en pied de page : son style se prépare ici.
		if ( $this->checks_order() && is_admin_bar_showing() ) {
			wp_add_inline_style( 'admin-bar', '#wpadminbar #wp-admin-bar-mrzco-order{display:none}#wpadminbar #wp-admin-bar-mrzco-order.mrzco-visible{display:block}' );
		}

		$categories = $this->active_categories();

		// Sans catégorie facultative, il n'y a rien à demander.
		if ( empty( $categories ) ) {
			return;
		}

		$settings = Settings::get();

		wp_enqueue_style( 'mrz-cookies-exp-cookieconsent', MRZCO_URL . 'assets/vendor/cookieconsent/cookieconsent.css', array(), '3.3.0' );
		wp_enqueue_style( 'mrz-cookies-exp', MRZCO_URL . 'public/css/public.css', array( 'mrz-cookies-exp-cookieconsent' ), MRZCO_VERSION );

		// Réglages du bandeau en variables CSS. Un réglage vide laisse la
		// valeur par défaut (palette d'un thème en blocs, ou neutre).
		$colors = array();
		foreach ( array( 'banner_bg', 'banner_color', 'button_bg', 'button_color' ) as $key ) {
			if ( $settings[ $key ] ) {
				$colors[] = '--mrzco-' . str_replace( '_', '-', $key ) . ':' . $settings[ $key ];
			}
		}
		// Fond derrière le bandeau : couleur choisie en transparence, flou en option.
		if ( $settings['overlay_color'] ) {
			$colors[] = '--mrzco-overlay:color-mix(in srgb,' . $settings['overlay_color'] . ' 55%,transparent)';
		} elseif ( $settings['blur'] ) {
			$colors[] = '--mrzco-overlay:rgba(0,0,0,.3)';
		}
		if ( $settings['blur'] ) {
			$colors[] = '--mrzco-blur:8px';
		}
		if ( (int) $settings['radius'] ) {
			$colors[] = '--mrzco-radius:' . (int) $settings['radius'] . 'px';
		}
		// Boutons pleins : posé sur #cc-main, où --mrzco-accent est défini.
		if ( 'filled' === $settings['button_style'] ) {
			wp_add_inline_style( 'mrz-cookies-exp', '#cc-main{--mrzco-button-fill:var(--mrzco-accent);--mrzco-button-text:var(--mrzco-on-accent)}' );
		} elseif ( 'highlight' === $settings['button_style'] ) {
			// « Tout accepter » plein, les autres en contour : les variables de la
			// librairie sont posées sur le bouton lui-même, survol compris.
			wp_add_inline_style( 'mrz-cookies-exp', '#cc-main [data-role="all"]{--cc-btn-primary-bg:var(--mrzco-accent);--cc-btn-primary-color:var(--mrzco-on-accent);--cc-btn-primary-hover-bg:var(--mrzco-accent);--cc-btn-primary-hover-color:var(--mrzco-on-accent)}' );
		}
		if ( $colors ) {
			wp_add_inline_style( 'mrz-cookies-exp', ':root{' . implode( ';', $colors ) . '}' );
		}

		$script_args = array(
			'in_footer' => true,
			'strategy'  => 'defer',
		);

		wp_enqueue_script( 'mrz-cookies-exp-cookieconsent', MRZCO_URL . 'assets/vendor/cookieconsent/cookieconsent.umd.js', array(), '3.3.0', $script_args );
		wp_enqueue_script( 'mrz-cookies-exp', MRZCO_URL . 'public/js/mrz-cookies-exp.js', array( 'mrz-cookies-exp-cookieconsent' ), MRZCO_VERSION, $script_args );
		wp_add_inline_script( 'mrz-cookies-exp', 'var mrzcoConfig = ' . wp_json_encode( $this->banner_config( $categories, $settings ) ) . ';', 'before' );
	}

	/**
	 * Configuration passée au script du bandeau. Les textes sont échappés ici :
	 * la librairie les insère en HTML.
	 *
	 * @param array $categories Catégories actives et leurs services.
	 * @param array $settings   Réglages.
	 * @return array
	 */
	private function banner_config( $categories, $settings ) {
		$labels       = Services::categories();
		$banner       = Settings::banner_texts();
		$sections     = array(
			array(
				'description' => esc_html__( 'Choose for each purpose whether you accept cookies. Your choice is kept for 6 months, and you can change it at any time.', 'mrz-cookies-exp' ),
			),
			array(
				'title'          => esc_html__( 'Strictly necessary cookies', 'mrz-cookies-exp' ),
				'description'    => esc_html__( 'These cookies are needed for the site to work: your cookie choices, security, and the cart on a shop. They cannot be disabled.', 'mrz-cookies-exp' ),
				'linkedCategory' => 'necessary',
			),
		);
		$config_categories = array(
			'necessary' => array(
				'enabled'  => true,
				'readOnly' => true,
			),
		);

		foreach ( $categories as $category => $services ) {
			$service_labels = wp_list_pluck( $services, 'label' );
			$cookies        = array();

			foreach ( $services as $service ) {
				$cookies = array_merge( $cookies, $service['cookies'] );
			}

			$sections[] = array(
				'title'          => esc_html( $labels[ $category ]['title'] ),
				'description'    => esc_html( sprintf( $labels[ $category ]['description'], wp_sprintf_l( '%l', $service_labels ) ) ),
				'linkedCategory' => $category,
			);

			$config_categories[ $category ] = array(
				'cookies' => $cookies,
			);
		}

		// Lien « En savoir + » vers la politique de confidentialité, à la suite du texte.
		$privacy_url = Settings::privacy_url();
		$learn_more  = $privacy_url ? ' <a href="' . esc_url( $privacy_url ) . '">' . esc_html__( 'Learn more', 'mrz-cookies-exp' ) . '</a>' : '';

		return array(
			'cookieName'  => self::COOKIE,
			'revision'    => (int) $settings['revision'],
			'position'    => $settings['position'],
			'overlay'     => (bool) $settings['overlay'],
			'buttonOrder' => $settings['button_order'],
			'logUrl'      => esc_url_raw( rest_url( Consent_Log::REST_NAMESPACE . '/log' ) ),
			'categories'  => $config_categories,
			'language'    => strtolower( substr( determine_locale(), 0, 2 ) ),
			'texts'       => array(
				'consentModal'     => array(
					'title'              => esc_html( $banner['title'] ),
					'description'        => nl2br( wp_kses( $banner['text'], Settings::allowed_html() ) ) . $learn_more,
					'acceptAllBtn'       => esc_html__( 'Accept all', 'mrz-cookies-exp' ),
					'acceptNecessaryBtn' => esc_html__( 'Reject all', 'mrz-cookies-exp' ),
					'showPreferencesBtn' => esc_html__( 'Customize', 'mrz-cookies-exp' ),
					'closeIconLabel'     => esc_html__( 'Continue without accepting', 'mrz-cookies-exp' ),
				),
				'preferencesModal' => array(
					'title'              => esc_html__( 'Cookie preferences', 'mrz-cookies-exp' ),
					'acceptAllBtn'       => esc_html__( 'Accept all', 'mrz-cookies-exp' ),
					'acceptNecessaryBtn' => esc_html__( 'Reject all', 'mrz-cookies-exp' ),
					'savePreferencesBtn' => esc_html__( 'Save my choices', 'mrz-cookies-exp' ),
					'closeIconLabel'     => esc_html__( 'Close', 'mrz-cookies-exp' ),
					'sections'           => $sections,
				),
			),
		);
	}

	/**
	 * [mrzco_manage] : bouton qui rouvre les préférences, pour le pied de page.
	 *
	 * @param array|string $atts Attributs.
	 * @return string
	 */
	public function shortcode_manage( $atts ) {
		if ( empty( $this->active_categories() ) ) {
			return '';
		}

		$atts = shortcode_atts(
			array(
				'label' => __( 'Cookie settings', 'mrz-cookies-exp' ),
			),
			$atts,
			'mrzco_manage'
		);

		return '<button type="button" class="mrzco-open mrzco-manage">' . esc_html( $atts['label'] ) . '</button>';
	}

	/**
	 * [mrzco_cookies] : tableau des cookies, pour la politique de confidentialité.
	 * Le cookie du plugin, puis les services cochés dans les réglages.
	 *
	 * @return string
	 */
	public function shortcode_cookies() {
		$categories = $this->active_categories();

		// Sans service, pas de bandeau ni de cookie : rien à lister.
		if ( empty( $categories ) ) {
			return '';
		}

		$labels = Services::categories();
		$rows   = array(
			array(
				'purpose' => __( 'Strictly necessary', 'mrz-cookies-exp' ),
				'service' => __( 'Your cookie choices', 'mrz-cookies-exp' ),
				'cookies' => self::COOKIE,
			),
		);

		foreach ( $categories as $category => $services ) {
			foreach ( $services as $service ) {
				$names = array();

				foreach ( $service['cookies'] as $cookie ) {
					$names[] = $cookie['prefix'] ? $cookie['name'] . '*' : $cookie['name'];
				}

				$rows[] = array(
					'purpose' => $labels[ $category ]['title'],
					'service' => $service['label'],
					'cookies' => implode( ', ', $names ),
				);
			}
		}

		$html = '<table class="mrzco-cookies"><thead><tr>'
			. '<th scope="col">' . esc_html__( 'Purpose', 'mrz-cookies-exp' ) . '</th>'
			. '<th scope="col">' . esc_html__( 'Service', 'mrz-cookies-exp' ) . '</th>'
			. '<th scope="col">' . esc_html__( 'Cookies', 'mrz-cookies-exp' ) . '</th>'
			. '</tr></thead><tbody>';

		foreach ( $rows as $row ) {
			$html .= '<tr><td>' . esc_html( $row['purpose'] ) . '</td><td>' . esc_html( $row['service'] ) . '</td><td><code>' . esc_html( $row['cookies'] ) . '</code></td></tr>';
		}

		return $html . '</tbody></table>';
	}

	/**
	 * WP Rocket : ne jamais retarder nos scripts ni GTM, sinon le Consent Mode
	 * et le bandeau attendent une interaction du visiteur.
	 *
	 * @param array $exclusions Motifs exclus.
	 * @return array
	 */
	public function rocket_delay_js_exclusions( $exclusions ) {
		$exclusions   = (array) $exclusions;
		$exclusions[] = 'mrz-cookies-exp';
		$exclusions[] = 'data-mrzco';
		$exclusions[] = 'mrzcoConfig';

		return $exclusions;
	}
}
