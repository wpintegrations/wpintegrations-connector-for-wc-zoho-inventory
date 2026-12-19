<?php
/**
 * REST routes. Capability-gated (manage_options) on top of core's nonce check.
 *
 * @package WPIntegrations\WcZohoInventory
 */

use WPIntegrations\WcZohoInventory\Http\Controllers\ConnectionController;
use WPIntegrations\WcZohoInventory\Http\Controllers\FlowController;
use WPIntegrations\WcZohoInventory\Http\Controllers\LogController;
use WPIntegrations\WcZohoInventory\Http\Controllers\MetaController;
use WPIntegrations\WcZohoInventory\Http\Controllers\OAuthController;
use WPIntegrations\WcZohoInventory\Http\Controllers\ReviewController;
use WPIntegrations\WcZohoInventory\Http\Controllers\SettingsController;

defined( 'ABSPATH' ) || exit;

return static function ( WPIntegrations\WcZohoInventory\Http\Router $router ): void {
	$router->get( '/meta', array( MetaController::class, 'show' ) );
	$router->get( '/sources', array( MetaController::class, 'sources' ) );

	$router->get( '/oauth/status', array( OAuthController::class, 'status' ) );
	$router->post( '/oauth/credentials', array( OAuthController::class, 'credentials' ) );
	$router->post( '/oauth/authorize', array( OAuthController::class, 'authorize' ) );
	$router->post( '/oauth/disconnect', array( OAuthController::class, 'disconnect' ) );
	// Authenticated by the single-use state token from /oauth/authorize.
	$router->public_get( '/oauth/callback', array( OAuthController::class, 'callback' ) );

	$router->post( '/connection/test', array( ConnectionController::class, 'test' ) );
	$router->post( '/connection/fields', array( ConnectionController::class, 'fields' ) );
	$router->post( '/connection/options', array( ConnectionController::class, 'options' ) );

	$router->get( '/flows', array( FlowController::class, 'index' ) );
	$router->post( '/flows', array( FlowController::class, 'store' ) );
	$router->put( '/flows/(?P<id>\d+)', array( FlowController::class, 'update' ) );
	$router->post( '/flows/(?P<id>\d+)/toggle', array( FlowController::class, 'toggle' ) );
	$router->delete( '/flows/(?P<id>\d+)', array( FlowController::class, 'destroy' ) );

	$router->get( '/logs', array( LogController::class, 'index' ) );
	$router->post( '/logs/delete', array( LogController::class, 'destroy' ) );
	$router->post( '/logs/clear', array( LogController::class, 'clear' ) );

	$router->post( '/review/dismiss', array( ReviewController::class, 'dismiss' ) );

	$router->get( '/settings', array( SettingsController::class, 'show' ) );
	$router->post( '/settings', array( SettingsController::class, 'update' ) );
};
