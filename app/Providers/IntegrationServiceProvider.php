<?php
/**
 * Registers built-in triggers/actions and boots available triggers.
 *
 * @package WPIntegrations\WcZohoInventory
 */

namespace WPIntegrations\WcZohoInventory\Providers;

use WPIntegrations\WcZohoInventory\Core\ServiceProvider;
use WPIntegrations\WcZohoInventory\Integrations\Actions\ZohoInventory\ZohoInventoryAction;
use WPIntegrations\WcZohoInventory\Integrations\Registry;
use WPIntegrations\WcZohoInventory\Integrations\Triggers\WooCommerce\WooCommerceTrigger;

defined( 'ABSPATH' ) || exit;

final class IntegrationServiceProvider extends ServiceProvider {

	public function boot(): void {
		$registry = $this->app->make( Registry::class );

		$registry->add_trigger( $this->app->make( WooCommerceTrigger::class ) );
		$registry->add_action( $this->app->make( ZohoInventoryAction::class ) );

		/**
		 * Add-ons register additional triggers and actions here.
		 *
		 * @param Registry $registry The integration registry.
		 */
		do_action( 'wpi_wczi_register_integrations', $registry );

		add_action(
			'init',
			static function () use ( $registry ) {
				foreach ( $registry->triggers() as $trigger ) {
					if ( $trigger->available() ) {
						$trigger->register();
					}
				}
			}
		);
	}
}
