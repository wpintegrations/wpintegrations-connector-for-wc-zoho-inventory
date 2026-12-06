<?php
/**
 * A box on the WooCommerce order screen showing what the order became in
 * Zoho Inventory: the sales order and the customer, each linked to Zoho.
 *
 * Works with both order storages (HPOS and posts). Read-only: it shows the
 * ids the actions stored on the order and calls no API.
 *
 * @package WPIntegrations\WcZohoInventory
 */

namespace WPIntegrations\WcZohoInventory\Admin;

use WPIntegrations\WcZohoInventory\Integrations\Actions\ZohoInventory\ZohoInventoryAction;
use WPIntegrations\WcZohoInventory\Integrations\Actions\ZohoInventory\ZohoInventoryOAuth;

defined( 'ABSPATH' ) || exit;

final class OrderMetaBox {

	/** @var ZohoInventoryOAuth */
	private $oauth;

	public function __construct( ZohoInventoryOAuth $oauth ) {
		$this->oauth = $oauth;
	}

	public function register(): void {
		add_action( 'add_meta_boxes', array( $this, 'add' ), 30 );
	}

	public function add(): void {
		if ( ! function_exists( 'wc_get_page_screen_id' ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		add_meta_box(
			'wpi-wczi-order',
			__( 'Zoho Inventory', 'wpintegrations-connector-for-wc-zoho-inventory' ),
			array( $this, 'render' ),
			wc_get_page_screen_id( 'shop-order' ),
			'side',
			'default'
		);
	}

	/**
	 * @param \WP_Post|\WC_Order $object The order, or its post on the legacy screen.
	 */
	public function render( $object ): void {
		$order = is_a( $object, 'WC_Order' ) ? $object : wc_get_order( $object instanceof \WP_Post ? $object->ID : 0 );
		if ( ! $order ) {
			return;
		}

		$org     = (string) $order->get_meta( ZohoInventoryAction::ORG_META );
		$so_id   = (string) $order->get_meta( ZohoInventoryAction::SALESORDER_META );
		$number  = (string) $order->get_meta( ZohoInventoryAction::SALESORDER_NUMBER_META );
		$contact = (string) $order->get_meta( ZohoInventoryAction::CONTACT_META );

		if ( '' === $so_id && '' === $contact ) {
			echo '<p>' . esc_html__( 'Not sent to Zoho Inventory yet. It is sent when it reaches the status an integration listens to.', 'wpintegrations-connector-for-wc-zoho-inventory' ) . '</p>';
			return;
		}

		$link = function ( string $fragment, string $text ) use ( $org ): string {
			if ( '' === $org || ! $this->oauth->connected() ) {
				return esc_html( $text );
			}
			return sprintf(
				'<a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a>',
				esc_url( $this->oauth->app_url( $org, $fragment ) ),
				esc_html( $text )
			);
		};

		echo '<ul style="margin:0">';
		if ( '' !== $so_id ) {
			printf(
				'<li><strong>%1$s</strong> %2$s</li>',
				esc_html__( 'Sales order:', 'wpintegrations-connector-for-wc-zoho-inventory' ),
				$link( 'salesorders/' . rawurlencode( $so_id ), '' !== $number ? $number : $so_id ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts above.
			);
		}
		if ( '' !== $contact ) {
			printf(
				'<li><strong>%1$s</strong> %2$s</li>',
				esc_html__( 'Customer:', 'wpintegrations-connector-for-wc-zoho-inventory' ),
				$link( 'contacts/' . rawurlencode( $contact ), __( 'Open in Zoho Inventory', 'wpintegrations-connector-for-wc-zoho-inventory' ) ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts above.
			);
		}
		echo '</ul>';
	}
}
