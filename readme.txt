=== WPIntegrations Connector with Zoho Inventory for WooCommerce ===
Contributors: wpintegrations
Tags: zoho inventory, woocommerce, sales orders, inventory, zoho
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Send WooCommerce orders to Zoho Inventory as sales orders, with the customer found or created by email and products matched by SKU.

== Description ==

**WPIntegrations Connector** turns your WooCommerce orders into Zoho Inventory sales orders — automatically, when an order reaches the status you choose.

= Why this plugin =

* **You choose the moment** — each integration listens to one order status. Processing (a paid order) is the default; Completed, On hold or any other status works too. An order is sent once per status, and an order that already has a sales order is never sent again.
* **No duplicate customers** — the customer is looked up in Zoho Inventory by email. A returning customer gets the new sales order on their existing record; a new one is created with the order's billing and shipping addresses.
* **Stock that stays right** — each order line is matched to a Zoho Inventory item with the same SKU, so Zoho tracks the stock. A product without a matching item is still sent, by name, and the log says which lines had no match.
* **Totals that match** — shipping, the order discount and the order's tax carry over, so the sales order total equals the WooCommerce order total. The order number becomes the sales order's reference number.
* **Draft or confirmed** — mark each sales order as confirmed, or leave it as a draft to review in Zoho Inventory.
* **Every Zoho data centre** — US, EU, India, Australia, Japan, Canada and the others. You connect with your own Zoho API client, so no token passes through anyone else.
* **Doesn't hold up checkout** — on hosts running PHP-FPM or LiteSpeed (most of them), delivery happens after the customer already has their confirmation.
* **Full delivery log** — see every request, response and failure, and the sales order number is added to the order's notes. Nothing is silent.
* **Right on the order screen** — a Zoho Inventory box on each WooCommerce order shows its sales order and customer, with links that open them in Zoho Inventory.
* **Secure by design** — your OAuth tokens are stored encrypted, every admin endpoint requires administrator capability, and nothing is sent anywhere except Zoho's API.
* **Modern WooCommerce** — compatible with High-Performance Order Storage (HPOS) and the block-based checkout.

= What this free version includes =

* Unlimited integrations and unlimited orders
* A sales order for each order: lines with quantity and price, shipping, discount, tax, order date and order number
* Customers found by email or created with their billing and shipping addresses
* The customer's name and email mapped from the order fields you choose
* Order lines matched to your Zoho Inventory items by SKU
* Your choice of organization, and of a confirmed or draft sales order
* A delivery log with the full request and response for every send
* The sales order and customer linked from the WooCommerce order screen

= What the Pro version adds =

* Every customer field: phone, mobile, company and website, plus fixed text and order details
* Custom checkout fields, such as VAT or tax numbers, and your Zoho Inventory custom fields
* Customers kept up to date: new accounts, changed addresses and returning customers
* A warehouse location and salesperson on every sales order
* WooCommerce taxes sent as your Zoho Inventory tax rates
* An invoice and the customer payment recorded when the order is paid
* Stock levels brought from Zoho Inventory into WooCommerce
* Past orders sent in bulk, and a queue that retries a failed send on its own

[Learn more about the Pro version](https://wpintegrations.net/plugins/connect-woocommerce-to-zoho-inventory/)

The full walkthrough is in the [getting-started guide](https://wpintegrations.net/docs/woocommerce-zoho-inventory-getting-started/).

= Source code and third-party libraries =

The complete, human-readable source of this plugin is public at [github.com/wpintegrations/wpintegrations-connector-for-wc-zoho-inventory](https://github.com/wpintegrations/wpintegrations-connector-for-wc-zoho-inventory).

The admin screens are a React app. The compiled bundle in `build/assets/` is generated with Vite from the source in `resources/js/`, which ships with the plugin together with `package.json` and `vite.config.mjs`. To rebuild it, install Node.js 18 or later and pnpm, then run `pnpm install` and `pnpm run build` in the plugin folder.

The bundle includes these open-source libraries:

* React and React DOM 18.3.1 (MIT) — [github.com/facebook/react](https://github.com/facebook/react)
* Ant Design 5.29.3 (MIT) — [github.com/ant-design/ant-design](https://github.com/ant-design/ant-design)
* Ant Design Icons 5.6.1 (MIT) — [github.com/ant-design/ant-design-icons](https://github.com/ant-design/ant-design-icons)

This plugin is built by WPIntegrations and is not affiliated with, endorsed by, or sponsored by WooCommerce, Automattic, or Zoho Corporation. "WooCommerce" and "Zoho Inventory" are the trademarks of their respective owners, used here only to describe what the plugin connects.

= Requirements =

* WooCommerce
* A Zoho Inventory organization
* A Server-based client created in the Zoho API Console (free, takes two minutes)

== External services ==

This plugin connects to **Zoho Inventory** and **Zoho Accounts** (operated by Zoho Corporation, https://www.zoho.com/inventory/). Nothing is sent until you connect an account and create an integration, and then only when an order reaches the status that integration listens to.

**Zoho Inventory API** — creates the sales orders.

* **What is sent:** for each order, the customer's name and email as you map them, and the order's billing and shipping addresses when a new customer is created; the order lines (product name, SKU, quantity and price), shipping, discount, tax, order date and order number for the sales order.
* **What is read:** your organizations, so you can pick one; contacts with the customer's email, to avoid duplicates; and items with a product's SKU, to link the order line to the item.
* **Connection test:** the Test connection button reads your organization list and creates nothing.
* **Where:** `https://www.zohoapis.com/inventory/v1/` or your data centre's own API domain (such as `zohoapis.eu` or `zohoapis.in`), authenticated with the OAuth token from your own Zoho API client.

**Zoho Accounts** — used only while connecting and when an access token is renewed. Your client's Client ID and Client Secret, the authorization code and the refresh token are sent to `https://accounts.zoho.com/oauth/v2/` or your data centre's accounts server (such as `accounts.zoho.eu`).

No data is sent to WPIntegrations or any other third party. Zoho terms of service: https://www.zoho.com/terms.html — privacy policy: https://www.zoho.com/privacy.html

== Installation ==

1. Install and activate the plugin.
2. In the Zoho API Console (https://api-console.zoho.com/), add a **Server-based Application** client. Use the Authorized redirect URI shown on the plugin's **Settings** tab. If your Zoho account is outside the US data centre, turn on Multi-DC for the client.
3. Paste the client's Client ID and Client Secret into the Settings tab and press **Connect to Zoho Inventory**.
4. Open the **Integrations** tab and create an integration: pick the order status to listen to (Processing by default), pick your organization, pick the order fields for the customer's name and email, and save.

== Frequently Asked Questions ==

= When is an order sent? =

When it reaches the status the integration listens to. Processing means the payment was received, so it is the default. Each order is sent at most once per status, and an order that already created a sales order is not sent again. Orders that reached the status before the integration existed are not sent.

= How are products matched to Zoho Inventory items? =

By SKU. Give the WooCommerce product (or variation) the same SKU as the Zoho Inventory item. A line whose SKU has no match is still added to the sales order by name, with its SKU in the description, and the log tells you how many lines were sent that way.

= Will it create duplicate customers? =

No. Before creating a customer, the plugin looks for a Zoho Inventory contact with the same email and uses it if found.

= How are taxes handled? =

Line prices are sent before tax, and the order's total tax is added to the sales order as an adjustment named "Tax (WooCommerce)", so the totals match whatever taxes your Zoho organization has set up.

= Which Zoho data centres are supported? =

All of them. Zoho tells the plugin which data centre your account belongs to when you connect. Accounts outside the US need Multi-DC turned on for the API client.

= Does it work with HPOS and the block checkout? =

Yes. Orders are read only through WooCommerce's order API, and the plugin declares compatibility with High-Performance Order Storage and the Cart and Checkout blocks.

= What happens if Zoho Inventory is temporarily unavailable? =

The order is not delivered, and the failure is recorded in the Logs tab with the full response.

= Where is the source code of the admin screens? =

In `resources/js/` inside the plugin, and publicly at [github.com/wpintegrations/wpintegrations-connector-for-wc-zoho-inventory](https://github.com/wpintegrations/wpintegrations-connector-for-wc-zoho-inventory). The compiled files in `build/` are generated from it with Vite: run `pnpm install` and then `pnpm run build` in the plugin folder.

= Where do I see errors? =

The **Logs** tab shows every delivery with the full request and response.

== Screenshots ==

1. Where orders go: a Zoho Inventory sales order for each WooCommerce order.
2. Name the integration and choose the order status that sends an order: Processing, a paid order, by default.
3. Pick the organization, map the customer's name and email, and mark the sales order as confirmed or leave it as a draft.
4. Every integration in one list, each with its own order status, switched on or off with a click.
5. The delivery log: every sales order created, with any order line that had no matching SKU.
6. Settings: your Zoho Inventory connection, and how long delivery logs are kept.

== Changelog ==

= 1.0.2 =
* New: after several deliveries in a row have worked, the plugin's own screen asks once for a review. Close it and it does not come back.

= 1.0.1 =
* Fix: the Pro link in the plugin now opens the WooCommerce to Zoho Inventory product page.

= 1.0.0 =
* Initial release: WooCommerce orders → Zoho Inventory sales orders when they reach a chosen status, customers found by email or created with their addresses, a Zoho Inventory box on the order screen, order lines matched to items by SKU, shipping, discount and tax carried over, confirmed or draft sales orders, every Zoho data centre, HPOS and block checkout compatibility, a delivery log, and encrypted credential storage.
