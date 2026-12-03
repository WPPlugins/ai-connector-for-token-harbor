<?php
/**
 * Token Harbor OpenAI-compatible text generation model.
 *
 * @package Ai_Connector_For_Token_Harbor
 */

declare(strict_types=1);

namespace AiConnectorForTokenHarbor\Models;

use AiConnectorForTokenHarbor\Provider\TokenHarborProvider;
use WordPress\AiClient\Providers\Http\DTO\Request;
use WordPress\AiClient\Providers\Http\DTO\RequestOptions;
use WordPress\AiClient\Providers\Http\Enums\HttpMethodEnum;
use WordPress\AiClient\Providers\OpenAiCompatibleImplementation\AbstractOpenAiCompatibleTextGenerationModel;

/**
 * Text generation via Token Harbor `/v1/chat/completions`.
 */
final class TokenHarborTextGenerationModel extends AbstractOpenAiCompatibleTextGenerationModel {

	/**
	 * {@inheritDoc}
	 *
	 * @param HttpMethodEnum                      $method  HTTP method.
	 * @param string                              $path    Relative path.
	 * @param array<string, string|list<string>>  $headers Headers.
	 * @param string|array<string, mixed>|null    $data    Body data.
	 */
	protected function createRequest( HttpMethodEnum $method, string $path, array $headers = array(), $data = null ): Request {
		$existing = $this->getRequestOptions();
		$options  = null !== $existing
			? RequestOptions::fromArray( $existing->toArray() )
			: new RequestOptions();

		if ( null === $options->getTimeout() ) {
			$options->setTimeout( 60.0 );
		}

		return new Request(
			$method,
			TokenHarborProvider::url( '/' . ltrim( $path, '/' ) ),
			$headers,
			$data,
			$options
		);
	}
}
