<?php
/**
 * Plugin settings (models, Pass filter, free routes).
 *
 * @package Ai_Connector_For_Token_Harbor
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Ai_Connector_For_Token_Harbor_Settings
 */
class Ai_Connector_For_Token_Harbor_Settings {

	const OPTION_DEFAULT_MODEL  = 'acth_default_model';
	const OPTION_FALLBACK_MODEL = 'acth_fallback_model';
	const OPTION_PASS_FILTER    = 'acth_pass_filter';

	/**
	 * Built-in Agent Pass–friendly default model.
	 */
	const FALLBACK_MODEL = 'glm-5.3-flash';

	/**
	 * Pass names as returned by Token Harbor `covered_by_plans`.
	 */
	const PASS_AGENT    = 'Agent Pass';
	const PASS_OFFICE   = 'Office Pass';
	const PASS_FRONTIER = 'Frontier Pass';

	/**
	 * Register Settings API fields for the Connectors REST surface.
	 *
	 * @return void
	 */
	public function register() {
		register_setting(
			'connectors',
			self::OPTION_DEFAULT_MODEL,
			array(
				'type'              => 'string',
				'label'             => __( 'Token Harbor default model', 'ai-connector-for-token-harbor' ),
				'description'       => __( 'Preferred Token Harbor model for WordPress AI features.', 'ai-connector-for-token-harbor' ),
				'sanitize_callback' => array( $this, 'sanitize_default_model' ),
				'default'           => self::FALLBACK_MODEL,
				'show_in_rest'      => true,
				'autoload'          => false,
			)
		);

		register_setting(
			'connectors',
			self::OPTION_FALLBACK_MODEL,
			array(
				'type'              => 'string',
				'label'             => __( 'Token Harbor fallback model', 'ai-connector-for-token-harbor' ),
				'description'       => __( 'Used when the default model fails (rate limit, unavailable, or payment required).', 'ai-connector-for-token-harbor' ),
				'sanitize_callback' => array( $this, 'sanitize_optional_model' ),
				'default'           => '',
				'show_in_rest'      => true,
				'autoload'          => false,
			)
		);

		register_setting(
			'connectors',
			self::OPTION_PASS_FILTER,
			array(
				'type'              => 'string',
				'label'             => __( 'Token Harbor Pass filter', 'ai-connector-for-token-harbor' ),
				'description'       => __( 'Only show models covered by the selected Token Harbor Pass.', 'ai-connector-for-token-harbor' ),
				'sanitize_callback' => array( $this, 'sanitize_pass_filter' ),
				'default'           => '',
				'show_in_rest'      => true,
				'autoload'          => false,
			)
		);

	}

	/**
	 * Allowed Pass filter values.
	 *
	 * @return list<string>
	 */
	public static function allowed_pass_filters() {
		return array(
			'',
			self::PASS_AGENT,
			self::PASS_OFFICE,
			self::PASS_FRONTIER,
		);
	}

	/**
	 * Sanitize required model ID.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public function sanitize_default_model( $value ) {
		$model = $this->sanitize_optional_model( $value );

		return '' !== $model ? $model : self::FALLBACK_MODEL;
	}

	/**
	 * Sanitize optional model ID (empty allowed).
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public function sanitize_optional_model( $value ) {
		$model = is_string( $value ) ? sanitize_text_field( wp_unslash( $value ) ) : '';

		return trim( $model );
	}

	/**
	 * Sanitize Pass filter.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public function sanitize_pass_filter( $value ) {
		$pass = is_string( $value ) ? sanitize_text_field( wp_unslash( $value ) ) : '';

		return in_array( $pass, self::allowed_pass_filters(), true ) ? $pass : '';
	}

	/**
	 * Get the configured default model ID (without re-applying the filter recursively).
	 *
	 * @return string
	 */
	public static function get_stored_default_model() {
		$stored = get_option( self::OPTION_DEFAULT_MODEL, self::FALLBACK_MODEL );
		$model  = is_string( $stored ) ? trim( $stored ) : '';

		return '' !== $model ? $model : self::FALLBACK_MODEL;
	}

	/**
	 * Get the configured default model ID.
	 *
	 * @return string
	 */
	public static function get_default_model() {
		/**
		 * Filter the default Token Harbor model ID.
		 *
		 * @param string $model Default model ID.
		 */
		return (string) apply_filters( 'acth_default_model', self::get_stored_default_model() );
	}

	/**
	 * Get the configured fallback model ID (empty if unset).
	 *
	 * @return string
	 */
	public static function get_stored_fallback_model() {
		$stored = get_option( self::OPTION_FALLBACK_MODEL, '' );
		$model  = is_string( $stored ) ? trim( $stored ) : '';

		if ( $model === self::get_stored_default_model() ) {
			return '';
		}

		return $model;
	}

	/**
	 * Get the Pass filter (empty = show all).
	 *
	 * @return string
	 */
	public static function get_pass_filter() {
		$stored = get_option( self::OPTION_PASS_FILTER, '' );
		$pass   = is_string( $stored ) ? trim( $stored ) : '';

		return in_array( $pass, self::allowed_pass_filters(), true ) ? $pass : '';
	}

	/**
	 * Whether a model ID is a free route.
	 *
	 * @param string $model_id Model ID.
	 * @return bool
	 */
	public static function is_free_model_id( $model_id ) {
		return (bool) preg_match( '/:free$/i', (string) $model_id );
	}

	/**
	 * Whether a model passes the configured Pass filter.
	 *
	 * Free routes always pass. Unknown coverage (`null`) is excluded when a Pass is selected.
	 *
	 * @param string     $model_id          Model ID.
	 * @param array|null $covered_by_plans  Token Harbor covered_by_plans value.
	 * @param string|null $pass_filter      Optional Pass override; null uses stored setting.
	 * @return bool
	 */
	public static function model_matches_pass_filter( $model_id, $covered_by_plans, $pass_filter = null ) {
		$pass = null === $pass_filter ? self::get_pass_filter() : (string) $pass_filter;
		if ( '' === $pass ) {
			return true;
		}

		if ( self::is_free_model_id( $model_id ) ) {
			return true;
		}

		if ( ! is_array( $covered_by_plans ) ) {
			return false;
		}

		return in_array( $pass, $covered_by_plans, true );
	}

	/**
	 * Ordered model IDs to try for WordPress AI / helper requests.
	 *
	 * @param string $primary Optional primary override (e.g. explicit request model).
	 * @return list<string>
	 */
	public static function get_model_preference_ids( $primary = '' ) {
		$primary = trim( (string) $primary );
		if ( '' === $primary ) {
			$primary = self::get_stored_default_model();
		}

		$fallback = self::get_stored_fallback_model();
		$ids      = array();

		$append = static function ( $id ) use ( &$ids ) {
			$id = trim( (string) $id );
			if ( '' === $id || in_array( $id, $ids, true ) ) {
				return;
			}
			$ids[] = $id;
		};

		$append( $primary );

		if ( '' !== $fallback ) {
			$append( $fallback );
		}

		/**
		 * Filter ordered Token Harbor model IDs to try.
		 *
		 * @param list<string> $ids     Preference chain.
		 * @param string       $primary Primary model ID.
		 */
		$filtered = apply_filters( 'acth_model_preference_ids', $ids, $primary );

		if ( ! is_array( $filtered ) ) {
			return $ids;
		}

		$out = array();
		foreach ( $filtered as $id ) {
			if ( is_string( $id ) && '' !== trim( $id ) && ! in_array( $id, $out, true ) ) {
				$out[] = trim( $id );
			}
		}

		return $out;
	}

	/**
	 * Fetch model catalog from Token Harbor using the connected API key.
	 *
	 * @param string|null $pass_filter Optional Pass filter. Null uses the stored setting; empty string disables filtering.
	 * @return array{models: list<array{id: string, covered_by_plans: array|null}>, ids: list<string>, error: string}
	 */
	public static function fetch_models( $pass_filter = null ) {
		$result = array(
			'models' => array(),
			'ids'    => array(),
			'error'  => '',
		);

		if ( ! acth_is_configured() ) {
			$result['error'] = __( 'Connect your Token Harbor API key first.', 'ai-connector-for-token-harbor' );
			return $result;
		}

		$models = acth_list_models();
		if ( is_wp_error( $models ) ) {
			$result['error'] = $models->get_error_message();
			return $result;
		}

		$pass    = null === $pass_filter ? self::get_pass_filter() : (string) $pass_filter;
		$catalog = array();
		$ids     = array();

		foreach ( $models as $model ) {
			if ( ! is_array( $model ) || empty( $model['id'] ) || ! is_string( $model['id'] ) ) {
				continue;
			}

			$id      = $model['id'];
			$covered = array_key_exists( 'covered_by_plans', $model ) ? $model['covered_by_plans'] : null;
			if ( null !== $covered && ! is_array( $covered ) ) {
				$covered = null;
			}

			if ( ! self::model_matches_pass_filter( $id, $covered, $pass ) ) {
				continue;
			}

			$catalog[] = array(
				'id'               => $id,
				'covered_by_plans' => $covered,
			);
			$ids[] = $id;
		}

		$ids = array_values( array_unique( $ids ) );
		sort( $ids, SORT_STRING );

		usort(
			$catalog,
			static function ( $a, $b ) {
				return strcmp( $a['id'], $b['id'] );
			}
		);

		$result['models'] = $catalog;
		$result['ids']    = $ids;

		return $result;
	}

	/**
	 * Fetch model IDs from Token Harbor using the connected API key.
	 *
	 * @return array{ids: list<string>, error: string} Model IDs and optional error message.
	 */
	public static function fetch_model_ids() {
		$fetched = self::fetch_models();

		return array(
			'ids'   => $fetched['ids'],
			'error' => $fetched['error'],
		);
	}
}
