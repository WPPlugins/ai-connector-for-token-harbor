<?php
/**
 * PSR-4 style autoloader for AI Connector for Token Harbor.
 *
 * @package Ai_Connector_For_Token_Harbor
 */

defined( 'ABSPATH' ) || exit;

spl_autoload_register(
	static function ( string $class ): void {
		$prefix = 'AiConnectorForTokenHarbor\\';
		$len    = strlen( $prefix );

		if ( 0 !== strncmp( $class, $prefix, $len ) ) {
			return;
		}

		$relative = substr( $class, $len );
		$file     = __DIR__ . '/' . str_replace( '\\', '/', $relative ) . '.php';

		if ( is_readable( $file ) ) {
			require $file;
		}
	}
);
