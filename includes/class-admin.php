<?php
/**
 * Admin assets and Connectors page integration.
 *
 * @package Ai_Connector_For_Token_Harbor
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Ai_Connector_For_Token_Harbor_Admin
 */
class Ai_Connector_For_Token_Harbor_Admin {

	/**
	 * Register script module.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'init', array( $this, 'register_script_module' ) );
		add_action( 'options-connectors-wp-admin_init', array( $this, 'enqueue_connectors_assets' ) );
		add_action( 'connectors-wp-admin_init', array( $this, 'enqueue_connectors_assets' ) );
	}

	/**
	 * Register the Connectors page script module.
	 *
	 * @return void
	 */
	public function register_script_module() {
		wp_register_script_module(
			'ai-connector-for-token-harbor/connectors',
			ACTH_PLUGIN_URL . 'assets/js/connectors-module.js',
			array(
				array(
					'id'     => '@wordpress/connectors',
					'import' => 'dynamic',
				),
			),
			ACTH_VERSION
		);
	}

	/**
	 * Enqueue Connectors page assets.
	 *
	 * @return void
	 */
	public function enqueue_connectors_assets() {
		wp_enqueue_script_module( 'ai-connector-for-token-harbor/connectors' );

		// Ensure classic script globals used by the module are present.
		wp_enqueue_script( 'wp-api-fetch' );
		wp_enqueue_script( 'wp-element' );
		wp_enqueue_script( 'wp-i18n' );
		wp_enqueue_script( 'wp-components' );
		wp_enqueue_style( 'wp-components' );

		wp_enqueue_style(
			'acth-connectors',
			ACTH_PLUGIN_URL . 'assets/css/connectors.css',
			array( 'wp-components' ),
			ACTH_VERSION
		);
	}
}
