<?php
/**
 * Application configuration.
 *
 * @package WPIntegrations\WcZohoInventory
 */

defined( 'ABSPATH' ) || exit;

return array(
	'providers' => array(
		WPIntegrations\WcZohoInventory\Providers\AppServiceProvider::class,
		WPIntegrations\WcZohoInventory\Providers\DatabaseServiceProvider::class,
		WPIntegrations\WcZohoInventory\Providers\IntegrationServiceProvider::class,
		WPIntegrations\WcZohoInventory\Providers\RetentionServiceProvider::class,
		WPIntegrations\WcZohoInventory\Providers\RestServiceProvider::class,
		WPIntegrations\WcZohoInventory\Providers\AdminServiceProvider::class,
	),
);
