<?php
/**
 * Uninstall cleanup for AI Connector for Token Harbor.
 *
 * @package Ai_Connector_For_Token_Harbor
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$acth_options = array(
	'acth_default_model',
	'acth_fallback_model',
	'acth_pass_filter',
);

foreach ( $acth_options as $acth_option ) {
	delete_option( $acth_option );
}

delete_transient( 'acth_model_catalog' );

if ( is_multisite() ) {
	$acth_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $acth_site_ids as $acth_site_id ) {
		foreach ( $acth_options as $acth_option ) {
			delete_blog_option( (int) $acth_site_id, $acth_option );
		}
	}
}
