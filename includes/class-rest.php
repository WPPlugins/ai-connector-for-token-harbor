<?php
/**
 * REST API for Token Harbor connector UI.
 *
 * @package Ai_Connector_For_Token_Harbor
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Ai_Connector_For_Token_Harbor_Rest
 */
class Ai_Connector_For_Token_Harbor_Rest {

	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register REST routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			'ai-connector-for-token-harbor/v1',
			'/models',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_models' ),
				'permission_callback' => static function () {
					return current_user_can( 'manage_options' );
				},
			)
		);
	}

	/**
	 * Return model catalog for the Connectors UI.
	 *
	 * @return WP_REST_Response
	 */
	public function get_models() {
		// Full catalog for the UI; Pass filtering happens client-side from covered_by_plans.
		$fetched = Ai_Connector_For_Token_Harbor_Settings::fetch_models( '' );

		return rest_ensure_response(
			array(
				'models'      => $fetched['models'],
				'ids'         => $fetched['ids'],
				'pass_filter' => Ai_Connector_For_Token_Harbor_Settings::get_pass_filter(),
				'error'       => $fetched['error'],
			)
		);
	}
}
