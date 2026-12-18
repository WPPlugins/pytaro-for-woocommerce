=== Pytaro for WooCommerce ===
Contributors: bglam
Tags: woocommerce, chatbot, ai assistant, product recommendations
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.4.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html

Add an AI shopping assistant to your WooCommerce product pages. A paid Pytaro account is required.

== Description ==

Pytaro adds an AI chatbot to WooCommerce product and catalog pages. A shopper can ask whether a particular size is in stock, compare prices across variants or check your return policy without leaving the product page.

* Connect your WooCommerce catalog with read-only access and review the imported products.
* Add your shipping and return policies, choose what the assistant can use and check sample answers.
* Customize the chat colors, launcher and contact details in the Pytaro dashboard.
* Let shoppers ask follow-up questions in English or Polish.
* Optionally measure cart actions and orders associated with a chat when the shopper agrees.

The WordPress plugin is free and licensed under GPL version 2 or later. The paid Pytaro service provides hosted catalog synchronization, knowledge storage and AI answers. The service is available to businesses in Poland and to businesses and individuals in the United States. One subscription covers one store. See [Polish plans](https://pytaro.com/) or [US plans](https://pytaro.com/en/) for pricing, eligibility and renewals.

= External service =

The plugin connects to Pytaro, a service operated by BGLAM sp. z o.o. It contacts the service after the store administrator enters a valid installation ID and enables the widget in WooCommerce → Pytaro. An existing installation may use the legacy service address pilot.pytaro.com for chat only. New installations use app.pytaro.com.

* The widget request includes the installation ID, the shop's origin and the storefront language (Polish or English). Like other web requests, it includes the visitor's IP address and browser request headers. Pytaro uses these details to display the configured widget, identify the store and operate the service.
* If a shopper sends a message, the chat submits the message and conversation context to Pytaro for a response. Pytaro uses OpenAI to generate responses from relevant store knowledge.
* Connecting the WooCommerce catalog is a separate step in the Pytaro dashboard. After you authorize read access in WooCommerce or provide a read-only REST API key in Pytaro, Pytaro uses those credentials to import product data. This plugin does not handle the credentials.

= Optional purchase measurement =

On app.pytaro.com the visitor can give separate permission in chat to associate product link clicks, cart activity and confirmed orders with that conversation. Chat works without this permission. The plugin respects a negative statistics decision from WP Consent API, Global Privacy Control and Do Not Track.

* After permission, the browser stores a temporary conversation authorization in localStorage (pytaro.sales.v1) and a first-party HTTPS cookie (__Host-pytaro_measure) containing only 1. Both expire within 24 hours. The cookie tells the shop whether to look up order information. A short-lived cart notice in the WooCommerce session carries successful additions across redirects.
* A measurement request includes a temporary authorization, event type and platform. A purchase also includes order total, currency and a store-specific keyed hash for deduplication. The plugin omits the order number, checkout access key, name, email, address, purchased item list, payment method and full checkout URL. Only the shop origin is used as the referrer.
* Confirmation requires an authorized WooCommerce thank-you page. Processing and completed orders qualify, as do on-hold cash-on-delivery orders. These figures describe orders and do not confirm payment collection or account for later refunds.
* Shoppers may withdraw permission in chat. A change of consent to denied also stops measurement. Pytaro retains matched events with the conversation for up to 30 days. Technical details are described in the [WooCommerce events documentation](https://developer.woocommerce.com/docs/block-development/extensible-blocks/cart-and-checkout-blocks/dom-events/) and [WP Consent API](https://wordpress.org/plugins/wp-consent-api/).

[Service terms](https://pytaro.com/regulamin/) · [Privacy policy](https://pytaro.com/polityka-prywatnosci/) · [Data processing terms](https://pytaro.com/powierzenie-danych/)

[US terms](https://pytaro.com/en/terms/) · [US privacy policy](https://pytaro.com/en/privacy/) · [US data processing terms](https://pytaro.com/en/dpa/)

== Installation ==

1. In WordPress, open Plugins → Add New Plugin, search for Pytaro for WooCommerce, select Install Now, then Activate. WooCommerce must be active.
2. Sign in at [app.pytaro.com](https://app.pytaro.com/). Verify your email address and HTTPS store domain using the DNS instructions in your account.
3. Choose Connect with WooCommerce, approve read access in your store and return to Pytaro. The import starts automatically. If the authorization screen is unavailable, create a dedicated read-only key under WooCommerce → Settings → Advanced → REST API and enter it only in the Pytaro dashboard. Never share keys by email or chat.
4. Review the imported catalog, prices and stock, store policies and contact details. Enable the catalog for answers, publish the approved knowledge and activate the widget in Pytaro.
5. Open the WordPress settings link in Pytaro or paste the 43-character installation ID into WooCommerce → Pytaro. Review the ID and confirm that you want to enable the service. Clear any WooCommerce page cache.
6. In a private window, check a public product page and ask about a specific variant. Confirm the price and stock against your store.

If you are upgrading, use the same plugin folder. Do not activate a second copy. Existing settings and the installation ID are preserved.

== Screenshots ==

1. A shopper compares clock sizes, prices and availability in a demo store. The conversation uses sample data.
2. The Pytaro settings page in WooCommerce. Review the installation ID and how the widget uses data before enabling it.

== Frequently Asked Questions ==

= Do I need another plugin, tracking code or API credentials for measurement? =

No. Measurement support is included. It uses the existing installation ID and the shopper's permission. The previous standalone Pytaro Sales 0.1.0 add-on is redundant after this update.

= How is the chat language selected? =

The widget sends the storefront language, Polish or English. Other locales default to English. Shoppers can switch languages in chat. Custom names and store content remain under your control.

= Where can I customize the widget? =

Use the Pytaro dashboard to set the assistant's name, launcher label, colors and position.

= How do I remove the widget from my shop? =

Disable the widget under WooCommerce → Pytaro and clear any page cache. You can keep the installation ID for later use. To end the connection, also disable the widget and disconnect the catalog in Pytaro. Under WooCommerce → Settings → Advanced → REST API, revoke only the key created for this connection. Verify that the chat is gone in a fresh private window. Disconnecting does not cancel the subscription.

= Where can I get support? =

Visit [pytaro.com](https://pytaro.com/) or email help@pytaro.com.

== Changelog ==

= 0.4.0 =
* Start chat in the storefront language, with a choice of Polish or English.
* Update setup, read-only catalog authorization, US availability and disconnection instructions.

= 0.3.2 =
* Keep the launcher and chat window readable when a theme changes the base font size. Leave room for wrapped launcher labels on smaller screens.

= 0.3.1 =
* Support WordPress.org language packs and add a Settings shortcut to the Plugins page.
* Let administrators review an installation ID from the Pytaro dashboard before enabling the service. Existing installations keep their settings.

= 0.3.0 =
* Added consent-based measurement for WooCommerce cart and order confirmation pages in the base plugin.
* Preserved installation IDs and settings. Added duplicate prevention for the legacy sales add-on.

= 0.2.1 =
* WordPress.org distribution and updates.
* Bundled widget launcher and Polish translations.
* Clearer opt-in and external service information.

= 0.2.0 =
* Added the production service address and support for existing installations.

== Upgrade Notice ==

= 0.4.0 =
The chat now follows your storefront language. Clear the cache for catalog pages after upgrading. Your installation ID and settings stay in place.

= 0.3.2 =
This update fixes chat sizing on custom themes. Your installation ID and settings are preserved.

= 0.3.1 =
This update simplifies setup. No new configuration is required for existing stores.

= 0.3.0 =
Existing installations keep their settings. Purchase measurement is available in the same plugin and requires the shopper's separate permission.
