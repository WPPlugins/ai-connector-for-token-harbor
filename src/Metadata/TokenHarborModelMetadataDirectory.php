<?php
/**
 * Token Harbor model metadata directory.
 *
 * @package Ai_Connector_For_Token_Harbor
 */

declare(strict_types=1);

namespace AiConnectorForTokenHarbor\Metadata;

use AiConnectorForTokenHarbor\Provider\TokenHarborProvider;
use WordPress\AiClient\Messages\Enums\ModalityEnum;
use WordPress\AiClient\Providers\Http\DTO\Request;
use WordPress\AiClient\Providers\Http\DTO\RequestOptions;
use WordPress\AiClient\Providers\Http\DTO\Response;
use WordPress\AiClient\Providers\Http\Enums\HttpMethodEnum;
use WordPress\AiClient\Providers\Models\DTO\ModelMetadata;
use WordPress\AiClient\Providers\Models\DTO\SupportedOption;
use WordPress\AiClient\Providers\Models\Enums\CapabilityEnum;
use WordPress\AiClient\Providers\Models\Enums\OptionEnum;
use WordPress\AiClient\Providers\OpenAiCompatibleImplementation\AbstractOpenAiCompatibleModelMetadataDirectory;

/**
 * Discovers Token Harbor models via GET /v1/models.
 */
final class TokenHarborModelMetadataDirectory extends AbstractOpenAiCompatibleModelMetadataDirectory {

	/**
	 * {@inheritDoc}
	 *
	 * @param HttpMethodEnum                     $method  HTTP method.
	 * @param string                             $path    Relative path.
	 * @param array<string, string|list<string>> $headers Headers.
	 * @param string|array<string, mixed>|null   $data    Body data.
	 */
	protected function createRequest( HttpMethodEnum $method, string $path, array $headers = array(), $data = null ): Request {
		$options = new RequestOptions();
		$options->setTimeout( 30.0 );

		return new Request(
			$method,
			TokenHarborProvider::url( '/' . ltrim( $path, '/' ) ),
			$headers,
			$data,
			$options
		);
	}

	/**
	 * {@inheritDoc}
	 *
	 * @return list<ModelMetadata>
	 */
	protected function parseResponseToModelMetadataList( Response $response ): array {
		$data = $response->getData();
		$list = array();

		$models = array();
		if ( is_array( $data ) && isset( $data['data'] ) && is_array( $data['data'] ) ) {
			$models = $data['data'];
		}

		$catalog = array();

		foreach ( $models as $model ) {
			if ( ! is_array( $model ) || empty( $model['id'] ) || ! is_string( $model['id'] ) ) {
				continue;
			}

			$model_id = $model['id'];
			$covered  = array_key_exists( 'covered_by_plans', $model ) ? $model['covered_by_plans'] : null;
			if ( null !== $covered && ! is_array( $covered ) ) {
				$covered = null;
			}

			$catalog[] = array(
				'id'               => $model_id,
				'covered_by_plans' => $covered,
			);

			if ( ! \Ai_Connector_For_Token_Harbor_Settings::model_matches_pass_filter( $model_id, $covered ) ) {
				continue;
			}

			$list[] = $this->createTextModelMetadata( $model_id );
		}

		if ( defined( 'ACTH_MODEL_CATALOG_TRANSIENT' ) ) {
			set_transient( ACTH_MODEL_CATALOG_TRANSIENT, $catalog, HOUR_IN_SECONDS );
		}

		if ( array() === $list ) {
			foreach ( $this->fallbackModelIds() as $model_id ) {
				$list[] = $this->createTextModelMetadata( $model_id );
			}
		}

		return $list;
	}

	/**
	 * Builds metadata for a text/chat model.
	 *
	 * @param string $model_id Model ID.
	 * @return ModelMetadata
	 */
	private function createTextModelMetadata( string $model_id ): ModelMetadata {
		return new ModelMetadata(
			$model_id,
			$model_id,
			array(
				CapabilityEnum::textGeneration(),
				CapabilityEnum::chatHistory(),
			),
			array(
				new SupportedOption( OptionEnum::systemInstruction() ),
				new SupportedOption( OptionEnum::maxTokens() ),
				new SupportedOption( OptionEnum::temperature() ),
				new SupportedOption( OptionEnum::topP() ),
				new SupportedOption( OptionEnum::stopSequences() ),
				new SupportedOption( OptionEnum::frequencyPenalty() ),
				new SupportedOption( OptionEnum::presencePenalty() ),
				new SupportedOption( OptionEnum::outputMimeType(), array( 'text/plain', 'application/json' ) ),
				new SupportedOption( OptionEnum::outputSchema() ),
				new SupportedOption( OptionEnum::functionDeclarations() ),
				new SupportedOption( OptionEnum::customOptions() ),
				new SupportedOption( OptionEnum::outputModalities(), array( array( ModalityEnum::text() ) ) ),
				new SupportedOption(
					OptionEnum::inputModalities(),
					array(
						array( ModalityEnum::text() ),
						array( ModalityEnum::text(), ModalityEnum::image() ),
					)
				),
			)
		);
	}

	/**
	 * Fallback model IDs when the live catalog cannot be loaded.
	 *
	 * @return list<string>
	 */
	private function fallbackModelIds(): array {
		/**
		 * Filter fallback Token Harbor model IDs.
		 *
		 * @param list<string> $model_ids Model IDs.
		 */
		$ids = apply_filters(
			'acth_fallback_model_ids',
			array(
				'glm-5.3-flash',
				'deepseek-v4.1-flash',
				'qwen3.8-flash',
			)
		);

		if ( ! is_array( $ids ) ) {
			return array( 'glm-5.3-flash' );
		}

		$clean = array();
		foreach ( $ids as $id ) {
			if ( is_string( $id ) && '' !== trim( $id ) ) {
				$clean[] = trim( $id );
			}
		}

		return array() !== $clean ? array_values( array_unique( $clean ) ) : array( 'glm-5.3-flash' );
	}
}
