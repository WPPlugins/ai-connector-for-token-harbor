<?php
/**
 * Public helper functions for AI Connector for Token Harbor.
 *
 * Helpers use the WordPress AI Client (`wp_ai_client_prompt()` / provider registry).
 * They never read or handle raw Connectors API keys.
 *
 * @package Ai_Connector_For_Token_Harbor
 */

defined( 'ABSPATH' ) || exit;

use AiConnectorForTokenHarbor\Provider\TokenHarborProvider;
use WordPress\AiClient\AiClient;
use WordPress\AiClient\Messages\DTO\Message;
use WordPress\AiClient\Messages\DTO\MessagePart;
use WordPress\AiClient\Messages\Enums\MessageRoleEnum;
use WordPress\AiClient\Providers\Models\Enums\CapabilityEnum;
use WordPress\AiClient\Providers\Models\DTO\ModelRequirements;

/**
 * Whether Token Harbor is configured for the AI Client (Connectors / env / constant).
 *
 * @return bool
 */
function acth_is_configured() {
	if ( ! class_exists( AiClient::class ) ) {
		return false;
	}

	try {
		return AiClient::defaultRegistry()->isProviderConfigured( TokenHarborProvider::ID );
	} catch ( Exception $e ) {
		return false;
	}
}

/**
 * Get the configured default Token Harbor model ID.
 *
 * @return string
 */
function acth_get_default_model() {
	return Ai_Connector_For_Token_Harbor_Settings::get_default_model();
}

/**
 * Ordered model IDs to try (default, then fallback).
 *
 * @param string $primary Optional primary model override.
 * @return list<string>
 */
function acth_get_model_preference_ids( $primary = '' ) {
	return Ai_Connector_For_Token_Harbor_Settings::get_model_preference_ids( $primary );
}

/**
 * Whether a generation error should trigger the next model in the preference chain.
 *
 * @param WP_Error $error Error from the AI Client.
 * @return bool
 */
function acth_is_retryable_model_error( $error ) {
	if ( ! is_wp_error( $error ) ) {
		return false;
	}

	$code    = $error->get_error_code();
	$message = strtolower( $error->get_error_message() );

	if ( in_array( $code, array( 'http_request_failed', 'ai_client_error' ), true ) ) {
		return true;
	}

	$needles = array(
		'payment required',
		'402',
		'rate limit',
		'too many requests',
		'429',
		'model not found',
		'does not exist',
		'unavailable',
		'overloaded',
		'timeout',
		'503',
		'502',
		'504',
		'covered by',
		'not included',
	);

	foreach ( $needles as $needle ) {
		if ( false !== strpos( $message, $needle ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Build Message DTOs from OpenAI-style message arrays.
 *
 * @param array $messages OpenAI-style messages.
 * @return array{history: list<Message>, prompt: string}|WP_Error
 */
function acth_parse_chat_messages( array $messages ) {
	$history = array();
	$prompt  = '';

	$count = count( $messages );
	if ( 0 === $count ) {
		return new WP_Error(
			'acth_missing_messages',
			__( 'No messages were provided.', 'ai-connector-for-token-harbor' )
		);
	}

	foreach ( $messages as $index => $message ) {
		if ( ! is_array( $message ) || empty( $message['content'] ) || ! is_string( $message['content'] ) ) {
			continue;
		}

		$role    = isset( $message['role'] ) && is_string( $message['role'] ) ? $message['role'] : 'user';
		$content = $message['content'];
		$is_last = ( $index === $count - 1 );

		if ( $is_last && 'user' === $role ) {
			$prompt = $content;
			continue;
		}

		if ( 'system' === $role ) {
			// System instruction is applied separately via using_system_instruction().
			continue;
		}

		$role_enum = ( 'assistant' === $role )
			? MessageRoleEnum::model()
			: MessageRoleEnum::user();

		$history[] = new Message( $role_enum, array( new MessagePart( $content ) ) );
	}

	if ( '' === $prompt ) {
		// Fall back to concatenating the last message content.
		$last = end( $messages );
		if ( is_array( $last ) && ! empty( $last['content'] ) && is_string( $last['content'] ) ) {
			$prompt = $last['content'];
		}
	}

	if ( '' === $prompt ) {
		return new WP_Error(
			'acth_missing_prompt',
			__( 'No user prompt was found in the messages.', 'ai-connector-for-token-harbor' )
		);
	}

	return array(
		'history' => $history,
		'prompt'  => $prompt,
	);
}

/**
 * Extract a system instruction from OpenAI-style messages, if present.
 *
 * @param array $messages Messages.
 * @return string
 */
function acth_extract_system_instruction( array $messages ) {
	foreach ( $messages as $message ) {
		if ( ! is_array( $message ) ) {
			continue;
		}
		if ( isset( $message['role'], $message['content'] ) && 'system' === $message['role'] && is_string( $message['content'] ) ) {
			return $message['content'];
		}
	}

	return '';
}

/**
 * Send a chat completion via the WordPress AI Client (Token Harbor provider).
 *
 * Does not handle API keys. Uses the connection configured under Settings → Connectors.
 *
 * @param array $messages OpenAI-style messages array.
 * @param array $args     Optional. model, temperature, max_tokens.
 * @return array|WP_Error OpenAI-shaped response on success for backward compatibility.
 */
function acth_chat_completion( array $messages, array $args = array() ) {
	if ( ! function_exists( 'wp_ai_client_prompt' ) ) {
		return new WP_Error(
			'acth_missing_ai_client',
			__( 'The WordPress AI Client is not available.', 'ai-connector-for-token-harbor' )
		);
	}

	if ( ! acth_is_configured() ) {
		return new WP_Error(
			'acth_missing_api_key',
			__( 'Token Harbor is not configured. Add your key under Settings → Connectors.', 'ai-connector-for-token-harbor' )
		);
	}

	$parsed = acth_parse_chat_messages( $messages );
	if ( is_wp_error( $parsed ) ) {
		return $parsed;
	}

	$primary = ! empty( $args['model'] ) && is_string( $args['model'] ) ? $args['model'] : '';
	$chain   = acth_get_model_preference_ids( $primary );

	if ( empty( $chain ) ) {
		return new WP_Error(
			'acth_missing_model',
			__( 'No Token Harbor model was provided.', 'ai-connector-for-token-harbor' )
		);
	}

	$preferences = array();
	foreach ( $chain as $model_id ) {
		$preferences[] = array( TokenHarborProvider::ID, $model_id );
	}

	$system = acth_extract_system_instruction( $messages );
	$last_error = null;

	foreach ( $preferences as $index => $preference ) {
		$builder = wp_ai_client_prompt( $parsed['prompt'] )
			->using_provider( TokenHarborProvider::ID )
			->using_model_preference( $preference );

		if ( ! empty( $parsed['history'] ) ) {
			$builder = $builder->with_history( ...$parsed['history'] );
		}

		if ( '' !== $system ) {
			$builder = $builder->using_system_instruction( $system );
		}

		if ( isset( $args['temperature'] ) && is_numeric( $args['temperature'] ) ) {
			$builder = $builder->using_temperature( (float) $args['temperature'] );
		}

		if ( isset( $args['max_tokens'] ) && is_numeric( $args['max_tokens'] ) ) {
			$builder = $builder->using_max_tokens( (int) $args['max_tokens'] );
		}

		$text = $builder->generate_text();

		if ( ! is_wp_error( $text ) ) {
			return array(
				'choices' => array(
					array(
						'message' => array(
							'role'    => 'assistant',
							'content' => (string) $text,
						),
					),
				),
				'model'   => $preference[1],
			);
		}

		$last_error = $text;

		if ( ! acth_is_retryable_model_error( $text ) ) {
			return $text;
		}
	}

	return $last_error;
}

/**
 * Extract assistant text from a chat completion response.
 *
 * @param array|WP_Error $response Response from acth_chat_completion().
 * @return string|WP_Error
 */
function acth_get_completion_text( $response ) {
	if ( is_wp_error( $response ) ) {
		return $response;
	}

	if ( empty( $response['choices'][0]['message']['content'] ) ) {
		return new WP_Error(
			'acth_empty_completion',
			__( 'Token Harbor returned an empty completion.', 'ai-connector-for-token-harbor' )
		);
	}

	return (string) $response['choices'][0]['message']['content'];
}

/**
 * List available models via the AI Client provider registry (no raw API key access).
 *
 * @return array|WP_Error List of model metadata arrays, or WP_Error.
 */
function acth_list_models() {
	if ( ! class_exists( AiClient::class ) ) {
		return new WP_Error(
			'acth_missing_ai_client',
			__( 'The WordPress AI Client is not available.', 'ai-connector-for-token-harbor' )
		);
	}

	if ( ! acth_is_configured() ) {
		return new WP_Error(
			'acth_missing_api_key',
			__( 'Token Harbor is not configured. Add your key under Settings → Connectors.', 'ai-connector-for-token-harbor' )
		);
	}

	try {
		$registry     = AiClient::defaultRegistry();
		$requirements = new ModelRequirements( array( CapabilityEnum::textGeneration() ), array() );
		$models       = $registry->findProviderModelsMetadataForSupport( TokenHarborProvider::ID, $requirements );

		$catalog = get_transient( ACTH_MODEL_CATALOG_TRANSIENT );
		if ( is_array( $catalog ) && ! empty( $catalog ) ) {
			return $catalog;
		}

		// Fallback: ids only from metadata (no covered_by_plans).
		$out = array();
		foreach ( $models as $model_metadata ) {
			$out[] = array(
				'id'               => $model_metadata->getId(),
				'covered_by_plans' => null,
			);
		}

		return $out;
	} catch ( Exception $e ) {
		return new WP_Error(
			'acth_list_models_failed',
			$e->getMessage()
		);
	}
}
