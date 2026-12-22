<?php
/**
 * Réglages : option unique, page sous Réglages.
 */

namespace Mrzco;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Settings {

	const OPTION = 'mrzco_settings';
	const PAGE   = 'mrz-cookies-exp';

	const RECONSENT_ACTION = 'mrzco_reconsent';

	/**
	 * Vrai pendant « Redemander le consentement » : la version augmente
	 * même si la liste des services n'a pas changé.
	 *
	 * @var bool
	 */
	private static $new_revision = false;

	/**
	 * Valeurs par défaut. `revision` est la version de la configuration :
	 * elle change quand la liste des services change, et le bandeau
	 * réapparaît alors pour tous les visiteurs.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'gtm_id'       => '',
			'services'     => array(),
			'consent_mode' => 'advanced',
			'privacy_page' => 0,
			'banner_bg'    => '',
			'banner_color' => '',
			'button_bg'    => '',
			'button_color' => '',
			'button_style' => 'outline',
			'button_order' => 'accept-first',
			'radius'       => 0,
			'banner_title' => '',
			'banner_text'  => '',
			'position'      => 'bottom-left',
			'overlay'       => false,
			'blur'          => false,
			'overlay_color' => '',
			'revision'     => 1,
		);
	}

	/**
	 * Réglages enregistrés, complétés par les valeurs par défaut.
	 *
	 * @return array
	 */
	public static function get() {
		$saved = get_option( self::OPTION, array() );

		return wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
	}

	/**
	 * URL de la politique de confidentialité : page choisie, sinon celle de WordPress.
	 *
	 * @return string URL, vide si aucune page publiée.
	 */
	public static function privacy_url() {
		$page_id = (int) self::get()['privacy_page'];

		// Polylang : la page dans la langue affichée.
		if ( $page_id && function_exists( 'pll_get_post' ) ) {
			$translated = (int) pll_get_post( $page_id );
			$page_id    = $translated ? $translated : $page_id;
		}

		if ( $page_id && 'publish' === get_post_status( $page_id ) ) {
			return (string) get_permalink( $page_id );
		}

		$url = get_privacy_policy_url();

		// Polylang sans traduction de la page de WordPress : il renvoie une
		// adresse vide. On garde alors la page dans sa langue d'origine
		// (valeur brute de l'option, avant le filtre de Polylang).
		if ( '' === $url ) {
			$options = wp_load_alloptions();
			$page_id = isset( $options['wp_page_for_privacy_policy'] ) ? (int) $options['wp_page_for_privacy_policy'] : 0;

			if ( $page_id && 'publish' === get_post_status( $page_id ) ) {
				$url = (string) get_permalink( $page_id );
			}
		}

		return $url;
	}

	/**
	 * Titre et texte du premier écran du bandeau : ceux saisis dans les
	 * réglages (traduits par Polylang s'il est actif), sinon les textes par
	 * défaut, traduits selon la langue du site.
	 *
	 * @param bool $default Vrai pour les textes par défaut seulement.
	 * @return array Clés title et text, en texte brut.
	 */
	public static function banner_texts( $default = false ) {
		$settings = self::get();
		$texts    = array(
			'title' => __( 'Cookies! 👋', 'mrz-cookies-exp' ),
			'text'  => __( 'Hello, we use cookies on our website to give you the best experience.', 'mrz-cookies-exp' ),
		);

		if ( $default ) {
			return $texts;
		}

		foreach ( array( 'title' => 'banner_title', 'text' => 'banner_text' ) as $key => $option ) {
			if ( '' !== $settings[ $option ] ) {
				$texts[ $key ] = function_exists( 'pll__' ) ? pll__( $settings[ $option ] ) : $settings[ $option ];
			}
		}

		return $texts;
	}

	/**
	 * Balises autorisées dans le texte du bandeau : liens et mise en forme simple.
	 *
	 * @return array Balises et attributs pour wp_kses().
	 */
	public static function allowed_html() {
		return array(
			'a'      => array(
				'href'   => true,
				'title'  => true,
				'target' => true,
				'rel'    => true,
			),
			'strong' => array(),
			'b'      => array(),
			'em'     => array(),
			'i'      => array(),
			'br'     => array(),
		);
	}

	/**
	 * Polylang : les textes saisis apparaissent dans Langues > Traductions
	 * des chaînes, pour être traduits dans chaque langue.
	 */
	public function register_polylang_strings() {
		if ( ! function_exists( 'pll_register_string' ) ) {
			return;
		}

		$settings = self::get();

		if ( '' !== $settings['banner_title'] ) {
			pll_register_string( 'mrzco_banner_title', $settings['banner_title'], 'MRZ Cookies Exp' );
		}

		if ( '' !== $settings['banner_text'] ) {
			pll_register_string( 'mrzco_banner_text', $settings['banner_text'], 'MRZ Cookies Exp', true );
		}
	}

	/**
	 * Positions du bandeau proposées dans les réglages.
	 *
	 * @return array Identifiant => libellé.
	 */
	public static function positions() {
		return array(
			'bottom-left' => __( 'Box at the bottom left', 'mrz-cookies-exp' ),
			'center'      => __( 'Box in the middle of the screen', 'mrz-cookies-exp' ),
			'bar'         => __( 'Bar along the bottom of the screen', 'mrz-cookies-exp' ),
			'compact'     => __( 'Compact floating bar, text and buttons on one line', 'mrz-cookies-exp' ),
		);
	}

	/**
	 * Ordres des boutons proposés dans les réglages.
	 *
	 * @return array Identifiant => libellé.
	 */
	public static function button_orders() {
		return array(
			'accept-first'    => __( 'Accept all, Reject all, Customize', 'mrz-cookies-exp' ),
			'reject-first'    => __( 'Reject all, Accept all, Customize', 'mrz-cookies-exp' ),
			'customize-first' => __( 'Customize, Reject all, Accept all', 'mrz-cookies-exp' ),
		);
	}

	/**
	 * Styles de boutons proposés.
	 *
	 * @return array Identifiant => libellé.
	 */
	public static function button_styles() {
		return array(
			'outline'   => __( 'Outlined', 'mrz-cookies-exp' ),
			'filled'    => __( 'Filled', 'mrz-cookies-exp' ),
			'highlight' => __( 'Accept all highlighted', 'mrz-cookies-exp' ),
		);
	}

	public function register() {
		add_action( 'init', array( $this, 'register_polylang_strings' ) );
		add_action( 'admin_init', array( $this, 'register_setting' ) );
		add_action( 'admin_menu', array( $this, 'add_page' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_filter( 'plugin_action_links_' . MRZCO_BASENAME, array( $this, 'action_links' ) );
		add_action( 'admin_post_' . self::RECONSENT_ACTION, array( $this, 'handle_reconsent' ) );
	}

	/**
	 * « Redemander le consentement à tous » : nouvelle version de la
	 * configuration, le bandeau revient chez chaque visiteur.
	 */
	public function handle_reconsent() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'mrz-cookies-exp' ), 403 );
		}

		check_admin_referer( self::RECONSENT_ACTION );

		self::$new_revision = true;
		update_option( self::OPTION, self::get() );
		self::$new_revision = false;

		// Message affiché une seule fois, sans paramètre dans l'URL (sinon il
		// reviendrait après le prochain enregistrement des réglages).
		set_transient( self::RECONSENT_ACTION . '_' . get_current_user_id(), 1, MINUTE_IN_SECONDS );

		wp_safe_redirect( admin_url( 'options-general.php?page=' . self::PAGE ) );
		exit;
	}

	public function register_setting() {
		register_setting(
			'mrzco',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => self::defaults(),
				'show_in_rest'      => false,
			)
		);

		add_settings_section( 'mrzco_tracking', __( 'Tracking', 'mrz-cookies-exp' ), '__return_null', self::PAGE );
		add_settings_section( 'mrzco_banner', __( 'Banner', 'mrz-cookies-exp' ), '__return_null', self::PAGE );

		add_settings_field( 'mrzco_gtm_id', __( 'Google Tag Manager container ID', 'mrz-cookies-exp' ), array( $this, 'field_gtm_id' ), self::PAGE, 'mrzco_tracking', array( 'label_for' => 'mrzco_gtm_id' ) );
		add_settings_field( 'mrzco_services', __( 'Services used on the site', 'mrz-cookies-exp' ), array( $this, 'field_services' ), self::PAGE, 'mrzco_tracking' );
		add_settings_field( 'mrzco_consent_mode', __( 'Consent Mode', 'mrz-cookies-exp' ), array( $this, 'field_consent_mode' ), self::PAGE, 'mrzco_tracking' );
		add_settings_field( 'mrzco_preview', __( 'Preview', 'mrz-cookies-exp' ), array( $this, 'field_preview' ), self::PAGE, 'mrzco_banner' );
		add_settings_field( 'mrzco_position', __( 'Position', 'mrz-cookies-exp' ), array( $this, 'field_position' ), self::PAGE, 'mrzco_banner' );
		add_settings_field( 'mrzco_overlay_color', __( 'Background behind the banner', 'mrz-cookies-exp' ), array( $this, 'field_color' ), self::PAGE, 'mrzco_banner', array( 'label_for' => 'mrzco_overlay_color', 'key' => 'overlay_color', 'description' => __( 'With the darkened background only. Empty: black, lighter when the page is blurred.', 'mrz-cookies-exp' ) ) );
		add_settings_field( 'mrzco_banner_title', __( 'Banner title', 'mrz-cookies-exp' ), array( $this, 'field_banner_title' ), self::PAGE, 'mrzco_banner', array( 'label_for' => 'mrzco_banner_title' ) );
		add_settings_field( 'mrzco_banner_text', __( 'Banner text', 'mrz-cookies-exp' ), array( $this, 'field_banner_text' ), self::PAGE, 'mrzco_banner', array( 'label_for' => 'mrzco_banner_text' ) );
		add_settings_field( 'mrzco_privacy_page', __( 'Privacy policy page', 'mrz-cookies-exp' ), array( $this, 'field_privacy_page' ), self::PAGE, 'mrzco_banner', array( 'label_for' => 'mrzco_privacy_page' ) );
		add_settings_field( 'mrzco_banner_bg', __( 'Banner background color', 'mrz-cookies-exp' ), array( $this, 'field_color' ), self::PAGE, 'mrzco_banner', array( 'label_for' => 'mrzco_banner_bg', 'key' => 'banner_bg', 'description' => __( 'Empty: the background color of a block theme, otherwise white.', 'mrz-cookies-exp' ) ) );
		add_settings_field( 'mrzco_banner_color', __( 'Banner text color', 'mrz-cookies-exp' ), array( $this, 'field_color' ), self::PAGE, 'mrzco_banner', array( 'label_for' => 'mrzco_banner_color', 'key' => 'banner_color', 'description' => __( 'Empty: the text color of a block theme, otherwise dark gray.', 'mrz-cookies-exp' ) ) );
		add_settings_field( 'mrzco_button_style', __( 'Button style', 'mrz-cookies-exp' ), array( $this, 'field_button_style' ), self::PAGE, 'mrzco_banner' );
		add_settings_field( 'mrzco_button_order', __( 'Button order', 'mrz-cookies-exp' ), array( $this, 'field_button_order' ), self::PAGE, 'mrzco_banner' );
		add_settings_field( 'mrzco_button_bg', __( 'Button color', 'mrz-cookies-exp' ), array( $this, 'field_color' ), self::PAGE, 'mrzco_banner', array( 'label_for' => 'mrzco_button_bg', 'key' => 'button_bg', 'description' => __( 'Background of filled buttons, outline and text of outlined buttons. Empty: the banner text color.', 'mrz-cookies-exp' ) ) );
		add_settings_field( 'mrzco_button_color', __( 'Button text color', 'mrz-cookies-exp' ), array( $this, 'field_color' ), self::PAGE, 'mrzco_banner', array( 'label_for' => 'mrzco_button_color', 'key' => 'button_color', 'description' => __( 'Text of filled buttons. Empty: the banner background color.', 'mrz-cookies-exp' ) ) );
		add_settings_field( 'mrzco_radius', __( 'Corner radius', 'mrz-cookies-exp' ), array( $this, 'field_radius' ), self::PAGE, 'mrzco_banner', array( 'label_for' => 'mrzco_radius' ) );
		add_settings_field( 'mrzco_reconsent', __( 'Visitor consent', 'mrz-cookies-exp' ), array( $this, 'field_reconsent' ), self::PAGE, 'mrzco_banner' );
	}

	/**
	 * Nettoie les réglages envoyés. La version est calculée à partir des
	 * réglages déjà enregistrés, jamais lue dans le formulaire.
	 *
	 * @param mixed $input Valeurs du formulaire.
	 * @return array
	 */
	public function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();
		$old   = self::get();
		$clean = self::defaults();

		$gtm_id = isset( $input['gtm_id'] ) ? strtoupper( trim( sanitize_text_field( $input['gtm_id'] ) ) ) : '';
		if ( '' === $gtm_id || preg_match( '/^GTM-[A-Z0-9]{4,12}$/', $gtm_id ) ) {
			$clean['gtm_id'] = $gtm_id;
		} else {
			$clean['gtm_id'] = $old['gtm_id'];
			add_settings_error( self::OPTION, 'mrzco_gtm_id', __( 'The Google Tag Manager ID must look like GTM-XXXXXXX. The previous value was kept.', 'mrz-cookies-exp' ) );
		}

		$services = isset( $input['services'] ) && is_array( $input['services'] ) ? array_map( 'sanitize_key', $input['services'] ) : array();
		$services = array_values( array_intersect( array_keys( Services::all() ), $services ) );

		$clean['services']     = $services;
		$clean['consent_mode'] = ( isset( $input['consent_mode'] ) && 'basic' === $input['consent_mode'] ) ? 'basic' : 'advanced';
		$clean['privacy_page'] = isset( $input['privacy_page'] ) ? absint( $input['privacy_page'] ) : 0;

		$clean['position'] = ( isset( $input['position'] ) && array_key_exists( $input['position'], self::positions() ) ) ? $input['position'] : 'bottom-left';
		$clean['overlay']  = ! empty( $input['overlay'] );
		$clean['blur']     = ! empty( $input['blur'] );

		$clean['banner_title'] = isset( $input['banner_title'] ) ? sanitize_text_field( $input['banner_title'] ) : '';
		$clean['banner_text']  = isset( $input['banner_text'] ) ? trim( wp_kses( (string) $input['banner_text'], self::allowed_html() ) ) : '';

		$clean['button_style'] = ( isset( $input['button_style'] ) && array_key_exists( $input['button_style'], self::button_styles() ) ) ? $input['button_style'] : 'outline';
		$clean['button_order'] = ( isset( $input['button_order'] ) && array_key_exists( $input['button_order'], self::button_orders() ) ) ? $input['button_order'] : 'accept-first';
		$clean['radius']       = isset( $input['radius'] ) ? min( 100, absint( $input['radius'] ) ) : 0;

		foreach ( array( 'banner_bg', 'banner_color', 'button_bg', 'button_color', 'overlay_color' ) as $key ) {
			$color         = isset( $input[ $key ] ) ? sanitize_hex_color( $input[ $key ] ) : '';
			$clean[ $key ] = $color ? $color : '';
		}

		$old_services = $old['services'];
		sort( $old_services );
		$new_services = $services;
		sort( $new_services );

		$clean['revision'] = max( 1, (int) $old['revision'] ) + ( $old_services === $new_services && ! self::$new_revision ? 0 : 1 );

		return $clean;
	}

	public function add_page() {
		add_options_page(
			__( 'MRZ Cookies', 'mrz-cookies-exp' ),
			__( 'MRZ Cookies', 'mrz-cookies-exp' ),
			'manage_options',
			self::PAGE,
			array( $this, 'render_page' )
		);
	}

	public function enqueue( $hook_suffix ) {
		if ( 'settings_page_' . self::PAGE !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'mrz-cookies-exp-admin', MRZCO_URL . 'admin/js/admin.js', array( 'wp-color-picker' ), MRZCO_VERSION, true );
	}

	public function action_links( $links ) {
		$url = admin_url( 'options-general.php?page=' . self::PAGE );

		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'mrz-cookies-exp' ) . '</a>' );

		return $links;
	}

	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<?php if ( delete_transient( self::RECONSENT_ACTION . '_' . get_current_user_id() ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'New configuration version: the banner will show again for every visitor. Clear the page cache if the site uses one.', 'mrz-cookies-exp' ); ?></p></div>
			<?php endif; ?>
			<?php $this->render_consistency_notice(); ?>
			<form action="options.php" method="post">
				<?php
				settings_fields( 'mrzco' );
				do_settings_sections( self::PAGE );
				submit_button();
				?>
			</form>
			<?php $this->render_detection(); ?>
			<?php $this->render_log(); ?>
		</div>
		<?php
	}

	/**
	 * Résultat de la détection des traceurs : plugins actifs (lus à chaque
	 * affichage) et dernière analyse de l'accueil.
	 */
	private function render_detection() {
		$scan     = get_option( Detector::OPTION, array() );
		$scan     = is_array( $scan ) ? $scan : array();
		$findings = array_merge( Detector::plugin_findings(), isset( $scan['findings'] ) ? (array) $scan['findings'] : array() );
		?>
		<h2 id="mrzco-detection"><?php esc_html_e( 'Tracker detection', 'mrz-cookies-exp' ); ?></h2>
		<p><?php esc_html_e( 'Only one source should remain: this plugin, which sets the default consent state and then loads Google Tag Manager.', 'mrz-cookies-exp' ); ?></p>
		<p>
			<?php
			if ( ! empty( $scan['time'] ) ) {
				printf(
					/* translators: %s: date and time of the last analysis. */
					esc_html__( 'Last analysis of the homepage: %s.', 'mrz-cookies-exp' ),
					esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $scan['time'] ) )
				);
			} else {
				esc_html_e( 'The homepage has not been analyzed yet.', 'mrz-cookies-exp' );
			}
			?>
		</p>
		<?php if ( ! empty( $scan['error'] ) ) : ?>
			<div class="notice notice-error inline"><p>
				<?php
				/* translators: %s: error message. */
				printf( esc_html__( 'The homepage could not be analyzed: %s', 'mrz-cookies-exp' ), esc_html( $scan['error'] ) );
				?>
			</p></div>
		<?php endif; ?>
		<?php if ( $findings ) : ?>
			<table class="widefat striped">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Source', 'mrz-cookies-exp' ); ?></th>
						<th scope="col"><?php esc_html_e( 'ID', 'mrz-cookies-exp' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Recommended action', 'mrz-cookies-exp' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $findings as $finding ) : ?>
						<tr>
							<td><?php echo esc_html( $finding['source'] ); ?></td>
							<td><code><?php echo esc_html( $finding['id'] ? $finding['id'] : '–' ); ?></code></td>
							<td><?php echo esc_html( $finding['advice'] ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php elseif ( ! empty( $scan['time'] ) && empty( $scan['error'] ) ) : ?>
			<div class="notice notice-success inline"><p><?php esc_html_e( 'Nothing found: the plugin is the only source.', 'mrz-cookies-exp' ); ?></p></div>
		<?php endif; ?>
		<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
			<input type="hidden" name="action" value="<?php echo esc_attr( Detector::ACTION ); ?>" />
			<?php wp_nonce_field( Detector::ACTION ); ?>
			<?php submit_button( __( 'Analyze the homepage', 'mrz-cookies-exp' ), 'secondary', 'mrzco-scan', false ); ?>
		</form>
		<?php
	}

	/**
	 * Réglages incohérents : GTM sans service (aucun bandeau, donc aucun
	 * consentement possible) ou services sans GTM (rien ne charge les balises).
	 */
	private function render_consistency_notice() {
		$settings = self::get();
		$message  = '';

		if ( $settings['gtm_id'] && ! $settings['services'] ) {
			$message = __( 'A Google Tag Manager container is set, but no service is checked: the banner is not shown, so visitors can never give their consent. Check the services used on the site.', 'mrz-cookies-exp' );
		} elseif ( ! $settings['gtm_id'] && $settings['services'] ) {
			$message = __( 'Services are checked, but no Google Tag Manager container is set: the banner asks for consent, but nothing loads the tags. Enter the container ID.', 'mrz-cookies-exp' );
		}

		if ( $message ) {
			echo '<div class="notice notice-warning"><p>' . esc_html( $message ) . '</p></div>';
		}
	}

	/**
	 * Journal de preuve : nombre d'enregistrements et export CSV.
	 */
	private function render_log() {
		$count = Consent_Log::count();
		?>
		<h2 id="mrzco-log"><?php esc_html_e( 'Consent log', 'mrz-cookies-exp' ); ?></h2>
		<p>
			<?php
			printf(
				/* translators: %d: number of months. */
				esc_html__( 'Each visitor choice is recorded as proof of consent: a random identifier (the one in the visitor\'s cookie), the date, the configuration version, the choice for each purpose and the page address. No IP address, no browser data. Entries are deleted after %d months.', 'mrz-cookies-exp' ),
				(int) Consent_Log::RETENTION_MONTHS
			);
			?>
		</p>
		<p>
			<?php
			printf(
				/* translators: %s: number of entries. */
				esc_html( _n( '%s entry in the log.', '%s entries in the log.', $count, 'mrz-cookies-exp' ) ),
				esc_html( number_format_i18n( $count ) )
			);
			?>
		</p>
		<?php if ( $count ) : ?>
			<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
				<input type="hidden" name="action" value="<?php echo esc_attr( Consent_Log::EXPORT_ACTION ); ?>" />
				<?php wp_nonce_field( Consent_Log::EXPORT_ACTION ); ?>
				<?php submit_button( __( 'Export as CSV', 'mrz-cookies-exp' ), 'secondary', 'mrzco-export', false ); ?>
			</form>
		<?php endif; ?>
		<?php
	}

	public function field_gtm_id() {
		$value = self::get()['gtm_id'];
		?>
		<input type="text" id="mrzco_gtm_id" name="<?php echo esc_attr( self::OPTION ); ?>[gtm_id]" value="<?php echo esc_attr( $value ); ?>" class="regular-text" placeholder="GTM-XXXXXXX" />
		<p class="description"><?php esc_html_e( 'The plugin loads the container right after the default consent state. Remove any other Google Tag Manager, Google Analytics or Meta Pixel code from the site.', 'mrz-cookies-exp' ); ?></p>
		<?php
	}

	public function field_services() {
		$enabled = self::get()['services'];
		?>
		<fieldset>
			<legend class="screen-reader-text"><?php esc_html_e( 'Services used on the site', 'mrz-cookies-exp' ); ?></legend>
			<?php foreach ( Services::all() as $service_id => $service ) : ?>
				<label>
					<input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[services][]" value="<?php echo esc_attr( $service_id ); ?>" <?php checked( in_array( $service_id, $enabled, true ) ); ?> />
					<?php echo esc_html( $service['label'] ); ?>
				</label><br />
			<?php endforeach; ?>
		</fieldset>
		<p class="description"><?php esc_html_e( 'A category without any checked service is not shown in the banner. Changing this list asks every visitor for consent again.', 'mrz-cookies-exp' ); ?></p>
		<?php
	}

	public function field_consent_mode() {
		$value = self::get()['consent_mode'];
		?>
		<fieldset>
			<legend class="screen-reader-text"><?php esc_html_e( 'Consent Mode', 'mrz-cookies-exp' ); ?></legend>
			<label>
				<input type="radio" name="<?php echo esc_attr( self::OPTION ); ?>[consent_mode]" value="basic" <?php checked( 'basic', $value ); ?> />
				<?php esc_html_e( 'Basic: no Google tag fires when the visitor refuses.', 'mrz-cookies-exp' ); ?>
			</label><br />
			<label>
				<input type="radio" name="<?php echo esc_attr( self::OPTION ); ?>[consent_mode]" value="advanced" <?php checked( 'advanced', $value ); ?> />
				<?php esc_html_e( 'Advanced: Google tags send cookieless pings when the visitor refuses (conversion modeling).', 'mrz-cookies-exp' ); ?>
			</label>
		</fieldset>
		<p class="description"><?php esc_html_e( 'Pushed to the data layer as mrzco_mode. Use the matching variant of the Google Tag Manager container.', 'mrz-cookies-exp' ); ?></p>
		<?php
	}

	public function field_preview() {
		if ( ! Services::active_categories( self::get()['services'] ) ) {
			echo '<p class="description">' . esc_html__( 'Check at least one service and save: without a service, there is no banner to show.', 'mrz-cookies-exp' ) . '</p>';
			return;
		}
		?>
		<p>
			<a class="button" href="<?php echo esc_url( add_query_arg( 'mrzco-preview', '1', home_url( '/' ) ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View the banner', 'mrz-cookies-exp' ); ?></a>
		</p>
		<p class="description"><?php esc_html_e( 'Opens the homepage in a new tab with the banner shown, even if you have already made your choice. Save your changes first.', 'mrz-cookies-exp' ); ?></p>
		<?php
	}

	public function field_position() {
		$settings = self::get();
		?>
		<fieldset>
			<legend class="screen-reader-text"><?php esc_html_e( 'Position', 'mrz-cookies-exp' ); ?></legend>
			<?php foreach ( self::positions() as $value => $label ) : ?>
				<label>
					<input type="radio" name="<?php echo esc_attr( self::OPTION ); ?>[position]" value="<?php echo esc_attr( $value ); ?>" <?php checked( $value, $settings['position'] ); ?> />
					<?php echo esc_html( $label ); ?>
				</label><br />
			<?php endforeach; ?>
			<label>
				<input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[overlay]" value="1" <?php checked( $settings['overlay'] ); ?> />
				<?php esc_html_e( 'Darken the page behind the banner until the visitor chooses', 'mrz-cookies-exp' ); ?>
			</label><br />
			<label>
				<input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[blur]" value="1" <?php checked( $settings['blur'] ); ?> />
				<?php esc_html_e( 'Blur the page behind the banner (with the background above)', 'mrz-cookies-exp' ); ?>
			</label>
		</fieldset>
		<p class="description"><?php esc_html_e( 'With the darkened background, the page cannot be used until the visitor chooses. Refusing stays as easy as accepting.', 'mrz-cookies-exp' ); ?></p>
		<?php
	}

	public function field_banner_title() {
		?>
		<input type="text" id="mrzco_banner_title" name="<?php echo esc_attr( self::OPTION ); ?>[banner_title]" value="<?php echo esc_attr( self::get()['banner_title'] ); ?>" placeholder="<?php echo esc_attr( self::banner_texts( true )['title'] ); ?>" class="regular-text" />
		<?php
	}

	public function field_banner_text() {
		?>
		<textarea id="mrzco_banner_text" name="<?php echo esc_attr( self::OPTION ); ?>[banner_text]" rows="4" class="large-text" placeholder="<?php echo esc_attr( self::banner_texts( true )['text'] ); ?>"><?php echo esc_textarea( self::get()['banner_text'] ); ?></textarea>
		<p class="description">
			<?php
			esc_html_e( 'Leave empty to keep the default text, translated in the language of the site.', 'mrz-cookies-exp' );
			echo ' ';
			esc_html_e( 'HTML allowed: links and simple formatting, for example <a href="/cookies/">our cookie policy</a>, <strong>, <em>.', 'mrz-cookies-exp' );
			if ( function_exists( 'pll_register_string' ) ) {
				echo ' ';
				esc_html_e( 'With Polylang, translate your texts in Languages > Translations.', 'mrz-cookies-exp' );
			}
			?>
		</p>
		<?php
	}

	public function field_privacy_page() {
		wp_dropdown_pages(
			array(
				'id'                => 'mrzco_privacy_page',
				'name'              => esc_attr( self::OPTION ) . '[privacy_page]',
				'selected'          => (int) self::get()['privacy_page'],
				'show_option_none'  => esc_html__( 'WordPress privacy policy page', 'mrz-cookies-exp' ),
				'option_none_value' => '0',
			)
		);
	}

	public function field_color( $args ) {
		$key   = $args['key'];
		$value = self::get()[ $key ];
		?>
		<input type="text" id="mrzco_<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( self::OPTION ); ?>[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $value ); ?>" class="mrzco-color" />
		<?php if ( ! empty( $args['description'] ) ) : ?>
			<p class="description"><?php echo esc_html( $args['description'] ); ?></p>
		<?php endif; ?>
		<?php
	}

	public function field_button_style() {
		$value = self::get()['button_style'];
		?>
		<fieldset>
			<legend class="screen-reader-text"><?php esc_html_e( 'Button style', 'mrz-cookies-exp' ); ?></legend>
			<?php foreach ( self::button_styles() as $style => $label ) : ?>
				<label>
					<input type="radio" name="<?php echo esc_attr( self::OPTION ); ?>[button_style]" value="<?php echo esc_attr( $style ); ?>" <?php checked( $style, $value ); ?> />
					<?php echo esc_html( $label ); ?>
				</label><br />
			<?php endforeach; ?>
		</fieldset>
		<p class="description"><?php esc_html_e( 'With Accept all highlighted, the other two buttons stay outlined. The French authority (CNIL) recommends giving Reject all the same prominence as Accept all.', 'mrz-cookies-exp' ); ?></p>
		<?php
	}

	public function field_button_order() {
		$value = self::get()['button_order'];
		?>
		<fieldset>
			<legend class="screen-reader-text"><?php esc_html_e( 'Button order', 'mrz-cookies-exp' ); ?></legend>
			<?php foreach ( self::button_orders() as $order => $label ) : ?>
				<label>
					<input type="radio" name="<?php echo esc_attr( self::OPTION ); ?>[button_order]" value="<?php echo esc_attr( $order ); ?>" <?php checked( $order, $value ); ?> />
					<?php echo esc_html( $label ); ?>
				</label><br />
			<?php endforeach; ?>
		</fieldset>
		<p class="description"><?php esc_html_e( 'Also applies to the preferences window, where Save my choices takes the place of Customize.', 'mrz-cookies-exp' ); ?></p>
		<?php
	}

	public function field_radius() {
		?>
		<input type="number" id="mrzco_radius" name="<?php echo esc_attr( self::OPTION ); ?>[radius]" value="<?php echo esc_attr( (string) (int) self::get()['radius'] ); ?>" min="0" max="100" step="1" class="small-text" /> px
		<p class="description"><?php esc_html_e( '0 for square corners. A high value (50 or more) gives pill-shaped buttons; the banner itself stays at 16 px at most.', 'mrz-cookies-exp' ); ?></p>
		<?php
	}

	public function field_reconsent() {
		?>
		<p>
			<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=' . self::RECONSENT_ACTION ), self::RECONSENT_ACTION ) ); ?>"><?php esc_html_e( 'Ask all visitors for consent again', 'mrz-cookies-exp' ); ?></a>
		</p>
		<p class="description"><?php esc_html_e( 'The banner shows again for every visitor. Changing the list of services does the same automatically. If the site uses a page cache, clear it afterwards.', 'mrz-cookies-exp' ); ?></p>
		<?php
	}
}
