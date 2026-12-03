<?php
/**
 * Main plugin bootstrap.
 *
 * @package Ai_Connector_For_Token_Harbor
 */

defined( 'ABSPATH' ) || exit;

use AiConnectorForTokenHarbor\Provider\TokenHarborProvider;
use WordPress\AiClient\AiClient;

/**
 * Class Ai_Connector_For_Token_Harbor_Plugin
 */
class Ai_Connector_For_Token_Harbor_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var Ai_Connector_For_Token_Harbor_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Settings handler.
	 *
	 * @var Ai_Connector_For_Token_Harbor_Settings
	 */
	public $settings;

	/**
	 * Admin UI.
	 *
	 * @var Ai_Connector_For_Token_Harbor_Admin
	 */
	public $admin;

	/**
	 * REST API.
	 *
	 * @var Ai_Connector_For_Token_Harbor_Rest
	 */
	public $rest;

	/**
	 * Get singleton.
	 *
	 * @return Ai_Connector_For_Token_Harbor_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->settings = new Ai_Connector_For_Token_Harbor_Settings();
		$this->admin    = new Ai_Connector_For_Token_Harbor_Admin();
		$this->rest     = new Ai_Connector_For_Token_Harbor_Rest();

		add_action( 'init', array( $this, 'register_provider' ), 5 );
		add_action( 'wp_connectors_init', array( $this, 'enrich_connector' ) );
		add_action( 'init', array( $this->settings, 'register' ) );
		add_filter( 'plugin_action_links_' . ACTH_PLUGIN_BASENAME, array( $this, 'action_links' ) );
		add_filter( 'wpai_preferred_text_models', array( $this, 'prefer_default_model' ) );

		$this->admin->register();
		$this->rest->register();
	}

	/**
	 * Register Token Harbor with the WordPress AI Client.
	 *
	 * @return void
	 */
	public function register_provider() {
		if ( ! function_exists( 'wp_supports_ai' ) || ! wp_supports_ai() ) {
			return;
		}

		if ( ! class_exists( AiClient::class ) ) {
			return;
		}

		try {
			$registry = AiClient::defaultRegistry();
			if ( $registry->hasProvider( TokenHarborProvider::class ) || $registry->hasProvider( TokenHarborProvider::ID ) ) {
				return;
			}
			$registry->registerProvider( TokenHarborProvider::class );
		} catch ( Exception $e ) {
			if ( function_exists( 'wp_trigger_error' ) ) {
				wp_trigger_error( __METHOD__, $e->getMessage() );
			}
		}
	}

	/**
	 * Prefer Token Harbor models (default → fallback) for WP AI.
	 *
	 * @param array $preferred_models Preferred provider/model pairs.
	 * @return array
	 */
	public function prefer_default_model( $preferred_models ) {
		if ( ! is_array( $preferred_models ) ) {
			$preferred_models = array();
		}

		if ( ! acth_is_configured() ) {
			return $preferred_models;
		}

		$ours = array();
		foreach ( Ai_Connector_For_Token_Harbor_Settings::get_model_preference_ids() as $model_id ) {
			$ours[] = array(
				TokenHarborProvider::ID,
				$model_id,
			);
		}

		if ( empty( $ours ) ) {
			return $preferred_models;
		}

		return array_merge( $ours, $preferred_models );
	}

	/**
	 * Attach plugin file metadata to the auto-registered connector.
	 *
	 * @param WP_Connector_Registry $registry Connector registry.
	 * @return void
	 */
	public function enrich_connector( $registry ) {
		if ( ! $registry instanceof WP_Connector_Registry ) {
			return;
		}

		if ( ! $registry->is_registered( TokenHarborProvider::ID ) ) {
			return;
		}

		$connector = $registry->unregister( TokenHarborProvider::ID );
		if ( ! is_array( $connector ) ) {
			return;
		}

		$connector['plugin'] = array(
			'file'      => ACTH_PLUGIN_BASENAME,
			'is_active' => static function (): bool {
				try {
					return AiClient::defaultRegistry()->hasProvider( TokenHarborProvider::ID );
				} catch ( Exception $e ) {
					return false;
				}
			},
		);

		$registry->register( TokenHarborProvider::ID, $connector );
	}

	/**
	 * Plugin row action links.
	 *
	 * @param array $links Existing links.
	 * @return array
	 */
	public function action_links( $links ) {
		array_unshift(
			$links,
			sprintf(
				'<a href="%s">%s</a>',
				esc_url( admin_url( 'options-connectors.php' ) ),
				esc_html__( 'Connectors', 'ai-connector-for-token-harbor' )
			)
		);

		return $links;
	}

	/**
	 * Activation callback.
	 *
	 * @return void
	 */
	public static function activate() {
		if ( false === get_option( Ai_Connector_For_Token_Harbor_Settings::OPTION_DEFAULT_MODEL, false ) ) {
			add_option(
				Ai_Connector_For_Token_Harbor_Settings::OPTION_DEFAULT_MODEL,
				Ai_Connector_For_Token_Harbor_Settings::FALLBACK_MODEL,
				'',
				'no'
			);
		}

		$instance = self::instance();
		$instance->register_provider();
	}

	/**
	 * Deactivation callback.
	 *
	 * @return void
	 */
	public static function deactivate() {
		// Leave settings; uninstall.php removes them.
	}
}
