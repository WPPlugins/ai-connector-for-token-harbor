<?php
/**
 * Token Harbor AI Client provider.
 *
 * @package Ai_Connector_For_Token_Harbor
 */

declare(strict_types=1);

namespace AiConnectorForTokenHarbor\Provider;

use AiConnectorForTokenHarbor\Metadata\TokenHarborModelMetadataDirectory;
use AiConnectorForTokenHarbor\Models\TokenHarborTextGenerationModel;
use WordPress\AiClient\Common\Exception\RuntimeException;
use WordPress\AiClient\Providers\ApiBasedImplementation\AbstractApiProvider;
use WordPress\AiClient\Providers\ApiBasedImplementation\ListModelsApiBasedProviderAvailability;
use WordPress\AiClient\Providers\Contracts\ModelMetadataDirectoryInterface;
use WordPress\AiClient\Providers\Contracts\ProviderAvailabilityInterface;
use WordPress\AiClient\Providers\DTO\ProviderMetadata;
use WordPress\AiClient\Providers\Enums\ProviderTypeEnum;
use WordPress\AiClient\Providers\Http\Enums\RequestAuthenticationMethod;
use WordPress\AiClient\Providers\Models\Contracts\ModelInterface;
use WordPress\AiClient\Providers\Models\DTO\ModelMetadata;

/**
 * OpenAI-compatible Token Harbor provider for the WordPress AI Client.
 */
final class TokenHarborProvider extends AbstractApiProvider {

	/**
	 * Provider ID used by the AI Client and Connectors registry.
	 */
	public const ID = 'token_harbor';

	/**
	 * {@inheritDoc}
	 */
	protected static function baseUrl(): string {
		/**
		 * Filter the Token Harbor OpenAI-compatible base URL.
		 *
		 * @param string $base_url Base URL without trailing slash.
		 */
		$base_url = (string) apply_filters( 'acth_base_url', ACTH_DEFAULT_BASE_URL );

		return untrailingslashit( $base_url ? $base_url : ACTH_DEFAULT_BASE_URL );
	}

	/**
	 * {@inheritDoc}
	 */
	protected static function createModel( ModelMetadata $model_metadata, ProviderMetadata $provider_metadata ): ModelInterface {
		foreach ( $model_metadata->getSupportedCapabilities() as $capability ) {
			if ( $capability->isTextGeneration() ) {
				return new TokenHarborTextGenerationModel( $model_metadata, $provider_metadata );
			}
		}

		throw new RuntimeException(
			'Unsupported Token Harbor model capabilities for model: ' . esc_html( $model_metadata->getId() )
		);
	}

	/**
	 * {@inheritDoc}
	 */
	protected static function createProviderMetadata(): ProviderMetadata {
		$description = __(
			'Route text generation through Token Harbor with one Universal Key across many models. Requires a Token Harbor account; usage is billed by Token Harbor.',
			'ai-connector-for-token-harbor'
		);

		return new ProviderMetadata(
			self::ID,
			'Token Harbor',
			ProviderTypeEnum::cloud(),
			'https://tokenharbor.ai/dashboard/api-keys',
			RequestAuthenticationMethod::apiKey(),
			$description,
			ACTH_PLUGIN_DIR . 'assets/images/token-harbor.svg'
		);
	}

	/**
	 * {@inheritDoc}
	 */
	protected static function createProviderAvailability(): ProviderAvailabilityInterface {
		return new ListModelsApiBasedProviderAvailability(
			static::modelMetadataDirectory()
		);
	}

	/**
	 * {@inheritDoc}
	 */
	protected static function createModelMetadataDirectory(): ModelMetadataDirectoryInterface {
		return new TokenHarborModelMetadataDirectory();
	}
}
