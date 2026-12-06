<?php
/**
 * WooCommerce trigger: an order reaching a status.
 *
 * Each order status is a source, so an integration listens to "order becomes
 * Processing" (the default) or any other status. An order is sent at most once
 * per status, however often it moves back and forth.
 *
 * @package WPIntegrations\WcZohoInventory
 */

namespace WPIntegrations\WcZohoInventory\Integrations\Triggers\WooCommerce;

use WPIntegrations\WcZohoInventory\Integrations\FlowRunner;
use WPIntegrations\WcZohoInventory\Integrations\Trigger;

defined( 'ABSPATH' ) || exit;

final class WooCommerceTrigger extends Trigger {

	/** Order meta listing the statuses already dispatched for the order. */
	const SENT_META = '_wpi_wczi_sent_statuses';

	/** @var WooCommerceOrderFields */
	private $fields;

	public function __construct( FlowRunner $runner, WooCommerceOrderFields $fields ) {
		parent::__construct( $runner );
		$this->fields = $fields;
	}

	public function key(): string {
		return 'woocommerce';
	}

	public function label(): string {
		return __( 'WooCommerce', 'wpintegrations-connector-for-wc-zoho-inventory' );
	}

	public function available(): bool {
		return class_exists( 'WooCommerce' ) && function_exists( 'wc_get_order' );
	}

	public function sources( bool $refresh = false ): array {
		return $this->fields->sources( $refresh );
	}

	public function register(): void {
		add_action( 'woocommerce_order_status_changed', array( $this, 'on_status_changed' ), 20, 4 );
	}

	/**
	 * @param int       $order_id Order id.
	 * @param string    $from     Previous status, without the wc- prefix.
	 * @param string    $to       New status, without the wc- prefix.
	 * @param \WC_Order $order    The order.
	 */
	public function on_status_changed( $order_id, $from, $to, $order = null ): void {
		$order = is_a( $order, 'WC_Order' ) ? $order : wc_get_order( (int) $order_id );
		if ( ! $order || ! is_a( $order, 'WC_Order' ) ) {
			return;
		}

		$to   = sanitize_key( (string) $to );
		$sent = array_values( array_filter( array_map( 'strval', (array) $order->get_meta( self::SENT_META ) ), 'strlen' ) );
		if ( '' === $to || in_array( $to, $sent, true ) ) {
			return;
		}
		$sent[] = $to;
		$order->update_meta_data( self::SENT_META, $sent );
		$order->save_meta_data();

		$values = $this->fields->values( $order );
		$this->remember_shape( $to, array_keys( $values ), (string) wc_get_order_status_name( $to ) );
		$this->dispatch( $to, $values, $this->order_meta( $order ) );
	}

	/**
	 * Delivery metadata. The user is the customer, not whoever changed the
	 * status.
	 *
	 * @param \WC_Order $order The order.
	 */
	private function order_meta( $order ): array {
		$created = $order->get_date_created();

		$meta = array(
			'page_url'     => '',
			'submitted_at' => $created ? gmdate( 'Y-m-d H:i:s', $created->getTimestamp() ) : gmdate( 'Y-m-d H:i:s' ),
			'order_id'     => (int) $order->get_id(),
		);

		$user = $order->get_user();
		if ( $user && $user->exists() ) {
			$meta['user_email'] = sanitize_email( (string) $user->user_email );
			$meta['user_name']  = sanitize_text_field( (string) $user->display_name );
		}

		return $meta;
	}
}
