<?php
/**
 * Registers REST routes from routes/api.php.
 *
 * @package WPIntegrations\WcZohoInventory
 */

namespace WPIntegrations\WcZohoInventory\Providers;

use WPIntegrations\WcZohoInventory\Core\ServiceProvider;
use WPIntegrations\WcZohoInventory\Http\Router;

defined( 'ABSPATH' ) || exit;

final class RestServiceProvider extends ServiceProvider {

	public function boot(): void {
		add_action(
			'rest_api_init',
			function () {
				$routes = require WPI_WCZI_PATH . 'routes/api.php';
				$routes( new Router( $this->app ) );
			}
		);
	}
}
