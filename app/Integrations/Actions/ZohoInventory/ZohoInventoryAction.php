<?php
/**
 * Turns a WooCommerce order into a Zoho Inventory sales order.
 *
 * The customer is found by email, or created with the order's billing and
 * shipping addresses. Each order line becomes a sales order line; a line whose
 * product SKU matches a Zoho item is linked to that item, so Zoho tracks the
 * stock. Shipping, discount and tax carry over, so the sales order total
 * matches the order total.
 *
 * @package WPIntegrations\WcZohoInventory
 */

namespace WPIntegrations\WcZohoInventory\Integrations\Actions\ZohoInventory;

use WPIntegrations\WcZohoInventory\Delivery\Result;
use WPIntegrations\WcZohoInventory\Integrations\Action;

defined( 'ABSPATH' ) || exit;

class ZohoInventoryAction extends Action {

	/** API path prefix under the account's API domain. */
	const BASE = '/inventory/v1';

	/** Order meta holding the Zoho sales order id, so an order is never sent twice. */
	const SALESORDER_META = '_wpi_wczi_salesorder_id';

	/** Order meta holding the sales order number, shown on the order screen. */
	const SALESORDER_NUMBER_META = '_wpi_wczi_salesorder_number';

	/** Order meta holding the Zoho contact id of the customer. */
	const CONTACT_META = '_wpi_wczi_contact_id';

	/** Order meta holding the organization the ids above belong to. */
	const ORG_META = '_wpi_wczi_organization_id';

	/** How long a looked-up list (organizations) stays cached. */
	const CACHE_TTL = 12 * HOUR_IN_SECONDS;

	/** How long a SKU → item id match stays cached. */
	const ITEM_CACHE_TTL = DAY_IN_SECONDS;

	/** @var ZohoInventoryOAuth */
	protected $oauth;

	public function __construct( ZohoInventoryOAuth $oauth ) {
		$this->oauth = $oauth;
	}

	public function key(): string {
		return 'zoho_inventory';
	}

	public function label(): string {
		return __( 'Zoho Inventory sales order', 'wpintegrations-connector-for-wc-zoho-inventory' );
	}

	public function connected(): bool {
		return $this->oauth->connected();
	}

	/**
	 * Customer fields the mapping writes: the name and email. The sales order
	 * itself is built from the order: lines, shipping, discount, tax, date and
	 * order number, and a new customer gets the order's addresses.
	 */
	public function target_fields(): array {
		return array(
			array( 'key' => 'contact_name', 'label' => __( 'Customer display name', 'wpintegrations-connector-for-wc-zoho-inventory' ), 'required' => true ),
			array( 'key' => 'email', 'label' => __( 'Email', 'wpintegrations-connector-for-wc-zoho-inventory' ), 'required' => true ),
			array( 'key' => 'first_name', 'label' => __( 'First name', 'wpintegrations-connector-for-wc-zoho-inventory' ) ),
			array( 'key' => 'last_name', 'label' => __( 'Last name', 'wpintegrations-connector-for-wc-zoho-inventory' ) ),
		);
	}

	public function flow_fields(): array {
		return array(
			array(
				'key'            => 'organization_id',
				'label'          => __( 'Organization', 'wpintegrations-connector-for-wc-zoho-inventory' ),
				'help'           => __( 'The Zoho Inventory organization that receives the sales orders.', 'wpintegrations-connector-for-wc-zoho-inventory' ),
				'type'           => 'select',
				'options_source' => 'organizations',
				'required'       => true,
			),
			array(
				'key'     => 'confirm',
				'label'   => __( 'Mark the sales order as confirmed', 'wpintegrations-connector-for-wc-zoho-inventory' ),
				'help'    => __( 'Off leaves it as a draft in Zoho Inventory.', 'wpintegrations-connector-for-wc-zoho-inventory' ),
				'type'    => 'boolean',
				'default' => '1',
			),
		);
	}

	public function validate_flow( array $field_map, array $settings ): ?string {
		if ( '' === (string) ( $settings['organization_id'] ?? '' ) ) {
			return __( 'Pick the Zoho Inventory organization.', 'wpintegrations-connector-for-wc-zoho-inventory' );
		}
		return null;
	}

	public function test_connection( array $credentials ): Result {
		if ( ! $this->oauth->connected() ) {
			return Result::failure( __( 'Connect Zoho Inventory first.', 'wpintegrations-connector-for-wc-zoho-inventory' ) );
		}

		$response = $this->oauth->get( self::BASE . '/organizations' );
		if ( null === $response ) {
			return Result::failure( $this->oauth->last_error() );
		}
		if ( ! $response->ok ) {
			return Result::failure( $this->error_message( $response ) );
		}

		$orgs  = is_array( $response->body ) ? (array) ( $response->body['organizations'] ?? array() ) : array();
		$names = array_filter( array_map( static function ( $org ) {
			return sanitize_text_field( (string) ( $org['name'] ?? '' ) );
		}, $orgs ) );

		return Result::success(
			$names
				/* translators: %s: comma-separated Zoho Inventory organization names. */
				? sprintf( __( 'Connected to Zoho Inventory: %s.', 'wpintegrations-connector-for-wc-zoho-inventory' ), implode( ', ', $names ) )
				: __( 'Connected to Zoho Inventory.', 'wpintegrations-connector-for-wc-zoho-inventory' )
		);
	}

	public function discover_options( string $key, array $settings ): array {
		if ( 'organizations' !== $key || ! $this->oauth->connected() ) {
			return array();
		}

		$cache_key = 'wpi_wczi_api_organizations';
		$cached    = get_transient( $cache_key );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$response = $this->oauth->get( self::BASE . '/organizations' );
		if ( ! $response || ! $response->ok || ! is_array( $response->body ) ) {
			return array();
		}

		$options = array();
		foreach ( (array) ( $response->body['organizations'] ?? array() ) as $org ) {
			$id = (string) ( $org['organization_id'] ?? '' );
			if ( '' === $id ) {
				continue;
			}
			$name      = sanitize_text_field( (string) ( $org['name'] ?? $id ) );
			$options[] = array(
				'value' => $id,
				'label' => '' !== $name ? $name : $id,
			);
		}

		set_transient( $cache_key, $options, self::CACHE_TTL );
		return $options;
	}

	public function execute( object $flow, array $payload ): Result {
		if ( ! $this->oauth->connected() ) {
			return Result::failure( __( 'Zoho Inventory is not connected — connect it under Settings.', 'wpintegrations-connector-for-wc-zoho-inventory' ) );
		}

		$settings = (array) ( $flow->settings ?? array() );
		$org_id   = (string) ( $settings['organization_id'] ?? '' );
		if ( '' === $org_id ) {
			return Result::failure( __( 'No Zoho Inventory organization is set on this integration.', 'wpintegrations-connector-for-wc-zoho-inventory' ) );
		}

		$meta  = (array) ( $payload['meta'] ?? array() );
		$order = function_exists( 'wc_get_order' ) ? wc_get_order( (int) ( $meta['order_id'] ?? 0 ) ) : null;
		if ( ! $order || ! is_a( $order, 'WC_Order' ) ) {
			return Result::failure( __( 'The WooCommerce order no longer exists.', 'wpintegrations-connector-for-wc-zoho-inventory' ) );
		}

		$existing = (string) $order->get_meta( self::SALESORDER_META );
		if ( '' !== $existing ) {
			/* translators: %s: Zoho sales order id. */
			return Result::success( sprintf( __( 'Already in Zoho Inventory (sales order %s), not sent again.', 'wpintegrations-connector-for-wc-zoho-inventory' ), $existing ) );
		}

		$mapped = $this->map_fields( $flow, $payload );
		$email  = sanitize_email( (string) ( $mapped['email'] ?? '' ) );
		if ( '' === $email || ! is_email( $email ) ) {
			return Result::failure( __( 'No valid email mapped — the customer is found or created by email.', 'wpintegrations-connector-for-wc-zoho-inventory' ) );
		}

		$customer = $this->find_or_create_customer( $org_id, $email, $mapped, $order );
		if ( is_string( $customer ) ) {
			return Result::failure( $customer );
		}
		list( $customer_id, $customer_note ) = $customer;

		$body      = $this->salesorder_body( $order, $customer_id, $org_id );
		$unmatched = (int) ( $body['_unmatched'] ?? 0 );
		unset( $body['_unmatched'] );
		$path    = self::BASE . '/salesorders?organization_id=' . rawurlencode( $org_id );
		$request = array( 'endpoint' => $path, 'payload' => $body );

		$response = $this->oauth->post( $path, $body );
		if ( null === $response ) {
			return Result::failure( $this->oauth->last_error(), $request );
		}
		if ( ! $response->ok ) {
			return Result::failure( $this->error_message( $response ), $request, array( 'code' => $response->code, 'body' => $response->body ) );
		}

		$so     = is_array( $response->body ) ? (array) ( $response->body['salesorder'] ?? ( $response->body['sales_order'] ?? array() ) ) : array();
		$so_id  = (string) ( $so['salesorder_id'] ?? '' );
		$number = sanitize_text_field( (string) ( $so['salesorder_number'] ?? $so_id ) );

		if ( '' !== $so_id ) {
			$order->update_meta_data( self::SALESORDER_META, $so_id );
			$order->update_meta_data( self::SALESORDER_NUMBER_META, $number );
			$order->update_meta_data( self::CONTACT_META, $customer_id );
			$order->update_meta_data( self::ORG_META, $org_id );
			$order->save_meta_data();
		}

		$notes = array( $customer_note );
		if ( '' !== $so_id && ! empty( $settings['confirm'] ) ) {
			$confirm = $this->oauth->post( self::BASE . '/salesorders/' . rawurlencode( $so_id ) . '/status/confirmed?organization_id=' . rawurlencode( $org_id ), array() );
			$notes[] = $confirm && $confirm->ok
				? __( 'Marked as confirmed.', 'wpintegrations-connector-for-wc-zoho-inventory' )
				/* translators: %s: Zoho error message. */
				: sprintf( __( 'Could not mark it confirmed: %s', 'wpintegrations-connector-for-wc-zoho-inventory' ), $confirm ? $this->error_message( $confirm ) : $this->oauth->last_error() );
		}

		if ( $unmatched ) {
			/* translators: %d: number of order lines without a matching Zoho item. */
			$notes[] = sprintf( _n( '%d line has no Zoho item with the same SKU and was sent by name.', '%d lines have no Zoho item with the same SKU and were sent by name.', $unmatched, 'wpintegrations-connector-for-wc-zoho-inventory' ), $unmatched );
		}

		/* translators: %s: Zoho sales order number. */
		$order->add_order_note( sprintf( __( 'Sent to Zoho Inventory as sales order %s.', 'wpintegrations-connector-for-wc-zoho-inventory' ), $number ) );

		return Result::success(
			/* translators: 1: Zoho sales order number, 2: extra notes. */
			trim( sprintf( __( 'Sales order %1$s created in Zoho Inventory. %2$s', 'wpintegrations-connector-for-wc-zoho-inventory' ), $number, implode( ' ', array_filter( $notes ) ) ) ),
			$request,
			array( 'code' => $response->code, 'body' => $response->body )
		);
	}

	/**
	 * The customer's Zoho contact id: an existing contact with the same email,
	 * or a new customer with the order's addresses.
	 *
	 * @param \WC_Order $order The order.
	 * @return array{0:string,1:string}|string [contact id, note] or an error message.
	 */
	protected function find_or_create_customer( string $org_id, string $email, array $mapped, $order ) {
		$found = $this->oauth->get( self::BASE . '/contacts?organization_id=' . rawurlencode( $org_id ) . '&email=' . rawurlencode( $email ) );
		if ( null === $found ) {
			return $this->oauth->last_error();
		}
		if ( $found->ok && is_array( $found->body ) ) {
			foreach ( (array) ( $found->body['contacts'] ?? array() ) as $contact ) {
				if ( 0 === strcasecmp( (string) ( $contact['email'] ?? '' ), $email ) && '' !== (string) ( $contact['contact_id'] ?? '' ) ) {
					return array( (string) $contact['contact_id'], __( 'Existing customer used.', 'wpintegrations-connector-for-wc-zoho-inventory' ) );
				}
			}
		}

		$name = trim( (string) ( $mapped['contact_name'] ?? '' ) );
		if ( '' === $name ) {
			$name = $email;
		}

		$person = array_filter(
			array(
				'first_name'         => (string) ( $mapped['first_name'] ?? '' ),
				'last_name'          => (string) ( $mapped['last_name'] ?? '' ),
				'email'              => $email,
				'is_primary_contact' => true,
			),
			static function ( $v ) {
				return '' !== $v;
			}
		);

		$body = array_filter(
			array(
				'contact_name'      => mb_substr( $name, 0, 200 ),
				'contact_type'      => 'customer',
				// A shopper is a person; Zoho would otherwise file them as a business.
				'customer_sub_type' => 'individual',
				'billing_address'   => $this->address( $order, 'billing' ),
				'shipping_address'  => $this->address( $order, 'shipping' ),
				'contact_persons'   => array( $person ),
			)
		);

		$created = $this->oauth->post( self::BASE . '/contacts?organization_id=' . rawurlencode( $org_id ), $body );
		if ( null === $created ) {
			return $this->oauth->last_error();
		}
		if ( ! $created->ok ) {
			/* translators: %s: Zoho error message. */
			return sprintf( __( 'Could not create the customer in Zoho Inventory: %s', 'wpintegrations-connector-for-wc-zoho-inventory' ), $this->error_message( $created ) );
		}

		$id = is_array( $created->body ) ? (string) ( $created->body['contact']['contact_id'] ?? '' ) : '';
		if ( '' === $id ) {
			return __( 'Zoho Inventory created the customer but returned no id.', 'wpintegrations-connector-for-wc-zoho-inventory' );
		}
		return array( $id, __( 'New customer created.', 'wpintegrations-connector-for-wc-zoho-inventory' ) );
	}

	/**
	 * A Zoho address block from one of the order's addresses, or an empty
	 * array when it has no street, city or postcode (a country alone is not
	 * an address).
	 *
	 * @param \WC_Order $order The order.
	 * @param string    $type  'billing' or 'shipping'.
	 */
	protected function address( $order, string $type ): array {
		$get = static function ( string $field ) use ( $order, $type ): string {
			$method = 'get_' . $type . '_' . $field;
			return is_callable( array( $order, $method ) ) ? (string) $order->$method() : '';
		};

		if ( '' === $get( 'address_1' ) . $get( 'city' ) . $get( 'postcode' ) ) {
			return array();
		}

		$country = $get( 'country' );
		$state   = $get( 'state' );
		if ( '' !== $country && function_exists( 'WC' ) && WC()->countries ) {
			$states  = (array) WC()->countries->get_states( $country );
			$state   = isset( $states[ $state ] ) ? html_entity_decode( (string) $states[ $state ], ENT_QUOTES ) : $state;
			$names   = (array) WC()->countries->get_countries();
			// WooCommerce labels some countries with their code, such as
			// "United States (US)"; Zoho wants the plain name.
			$country = isset( $names[ $country ] ) ? trim( (string) preg_replace( '/\s*\([A-Z]{2,3}\)$/', '', html_entity_decode( (string) $names[ $country ], ENT_QUOTES ) ) ) : $country;
		}

		return array_filter(
			array(
				'attention' => trim( $get( 'first_name' ) . ' ' . $get( 'last_name' ) ),
				'address'   => $get( 'address_1' ),
				'street2'   => $get( 'address_2' ),
				'city'      => $get( 'city' ),
				'state'     => $state,
				'zip'       => $get( 'postcode' ),
				'country'   => $country,
				'phone'     => 'billing' === $type ? $get( 'phone' ) : '',
			),
			'strlen'
		);
	}

	/**
	 * The sales order body. Line rates are before discount and tax; the
	 * order's discount, shipping and tax follow as order-level amounts, so the
	 * totals match without depending on the organization's tax setup.
	 *
	 * @param \WC_Order $order The order.
	 */
	protected function salesorder_body( $order, string $customer_id, string $org_id ): array {
		$decimals  = function_exists( 'wc_get_price_decimals' ) ? wc_get_price_decimals() : 2;
		$lines     = array();
		$unmatched = 0;

		foreach ( $order->get_items( 'line_item' ) as $item ) {
			$qty = (float) $item->get_quantity();
			if ( $qty <= 0 ) {
				continue;
			}
			$product = $item->get_product();
			$sku     = $product ? (string) $product->get_sku() : '';
			$line    = array(
				'name'     => mb_substr( (string) $item->get_name(), 0, 255 ),
				'quantity' => $qty,
				'rate'     => round( (float) $item->get_subtotal() / $qty, $decimals ),
			);

			$item_id = '' !== $sku ? $this->item_id_for_sku( $org_id, $sku ) : '';
			if ( '' !== $item_id ) {
				$line = array(
					'item_id'  => $item_id,
					'quantity' => $qty,
					'rate'     => $line['rate'],
				);
			} else {
				++$unmatched;
				if ( '' !== $sku ) {
					/* translators: %s: product SKU. */
					$line['description'] = sprintf( __( 'SKU: %s', 'wpintegrations-connector-for-wc-zoho-inventory' ), $sku );
				}
			}
			$lines[] = $line;
		}

		$created = $order->get_date_created();
		$body    = array(
			'customer_id'      => $customer_id,
			'reference_number' => mb_substr( (string) $order->get_order_number(), 0, 50 ),
			'date'             => $created ? $created->date( 'Y-m-d' ) : gmdate( 'Y-m-d' ),
			'line_items'       => $lines,
		);

		$discount = (float) $order->get_discount_total();
		if ( $discount > 0 ) {
			$body['discount']              = wc_format_decimal( $discount, $decimals );
			$body['discount_type']         = 'entity_level';
			$body['is_discount_before_tax'] = true;
		}

		$shipping = (float) $order->get_shipping_total();
		if ( $shipping > 0 ) {
			$body['shipping_charge'] = wc_format_decimal( $shipping, $decimals );
		}

		$tax = (float) $order->get_total_tax();
		if ( $tax > 0 ) {
			$body['adjustment']             = wc_format_decimal( $tax, $decimals );
			$body['adjustment_description'] = __( 'Tax (WooCommerce)', 'wpintegrations-connector-for-wc-zoho-inventory' );
		}

		$body['_unmatched'] = $unmatched;
		return $body;
	}

	/**
	 * The Zoho item id whose SKU equals the product's, or ''. Matches are
	 * cached a day; misses only briefly, so a new Zoho item is picked up soon.
	 */
	protected function item_id_for_sku( string $org_id, string $sku ): string {
		$cache_key = 'wpi_wczi_api_sku_' . md5( $org_id . '|' . $sku );
		$cached    = get_transient( $cache_key );
		if ( false !== $cached ) {
			return (string) $cached;
		}

		$response = $this->oauth->get( self::BASE . '/items?organization_id=' . rawurlencode( $org_id ) . '&sku=' . rawurlencode( $sku ) );
		$id       = '';
		if ( $response && $response->ok && is_array( $response->body ) ) {
			foreach ( (array) ( $response->body['items'] ?? array() ) as $zoho_item ) {
				if ( (string) ( $zoho_item['sku'] ?? '' ) === $sku && '' !== (string) ( $zoho_item['item_id'] ?? '' ) ) {
					$id = (string) $zoho_item['item_id'];
					break;
				}
			}
		} elseif ( ! $response || ! $response->ok ) {
			// An API failure is not a "no match": don't cache it.
			return '';
		}

		set_transient( $cache_key, $id, '' === $id ? 10 * MINUTE_IN_SECONDS : self::ITEM_CACHE_TTL );
		return $id;
	}

	/**
	 * A readable message from a Zoho error response ({code, message}).
	 *
	 * @param object $response Normalized Http response.
	 */
	protected function error_message( object $response ): string {
		if ( 0 === $response->code ) {
			/* translators: %s: transport error message. */
			return sprintf( __( 'Could not reach Zoho Inventory: %s', 'wpintegrations-connector-for-wc-zoho-inventory' ), $response->error );
		}
		if ( 401 === $response->code ) {
			return __( 'Zoho Inventory rejected the connection (401). Reconnect under Settings.', 'wpintegrations-connector-for-wc-zoho-inventory' );
		}
		if ( 429 === $response->code ) {
			return __( 'Zoho Inventory rate limit reached (429). Try again in a minute.', 'wpintegrations-connector-for-wc-zoho-inventory' );
		}
		$body = is_array( $response->body ) ? $response->body : array();
		if ( isset( $body['message'] ) ) {
			/* translators: 1: HTTP status code, 2: Zoho error code, 3: Zoho message. */
			return sprintf( __( 'Zoho Inventory error (HTTP %1$d, code %2$s): %3$s', 'wpintegrations-connector-for-wc-zoho-inventory' ), $response->code, (string) ( $body['code'] ?? '?' ), sanitize_text_field( (string) $body['message'] ) );
		}
		$detail = is_array( $response->body ) ? wp_json_encode( $response->body ) : (string) $response->body;
		/* translators: 1: HTTP status code, 2: error detail. */
		return sprintf( __( 'Zoho Inventory error (HTTP %1$d): %2$s', 'wpintegrations-connector-for-wc-zoho-inventory' ), $response->code, mb_substr( $detail, 0, 300 ) );
	}
}
