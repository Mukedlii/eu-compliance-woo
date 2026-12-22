=== EU Compliance for WooCommerce ===
Contributors: mukedlii
Tags: woocommerce, eu compliance, withdrawal button, omnibus, gpsr
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

EU shop display tools for WooCommerce: withdrawal button with two-step form and dated email confirmation, legal-guarantee badge, Omnibus 30-day lowest price, and GPSR product-safety fields.

== Description ==

EU Compliance for WooCommerce helps you display the consumer information EU rules ask webshops to show, directly inside WooCommerce. It is a display and record-keeping tool: it shows the information you enter and stores withdrawal requests. It does not provide legal advice and does not by itself make a shop legally compliant — check your obligations for the countries you sell to.

**Withdrawal button**

Since 19 June 2026, Directive (EU) 2023/2673 asks distance sellers to offer a clearly labelled withdrawal function ("Withdraw from contract here") during the 14-day withdrawal period, with a confirmation step and an immediate dated confirmation to the consumer. This plugin provides:

* The `[eu_withdrawal_button]` shortcode: a labelled button that opens a form (name, email, order number, optional message).
* A two-step flow: the customer reviews a summary and explicitly confirms.
* An immediate dated confirmation email to the customer, a notification email to the shop, and a stored record under WooCommerce → Withdrawal requests.
* An optional footer link so the function is easy to find.

**Legal-guarantee badge**

Shows a "2-year legal guarantee" badge on product pages (also available as the `[eu_warranty_badge]` shortcode), so the statutory guarantee of conformity is visible before purchase.

**Omnibus lowest price**

When a product is on sale, the plugin displays the lowest price of the previous 30 days under the price, based on the price history it records each time you save a product. Note: history starts when the plugin is installed, so the line appears once enough history exists and differs from the current sale price.

**GPSR product-safety fields**

Adds manufacturer, EU responsible person, product identifier and safety-warning fields to each product (Product data → General) and shows them in a "Product safety" tab on the product page when filled in, helping you display the information the General Product Safety Regulation (EU) 2023/988 asks for in distance offers.

**Settings**

WooCommerce → EU Compliance: footer link on/off, button label, notification email, and toggles for the badge, Omnibus line and safety tab.

A separate Pro add-on is planned outside WordPress.org with packaging-document generation, EPR report export and an evidence log. Nothing in this free plugin is restricted without it; every feature above is fully functional on its own.

== Installation ==

1. Install and activate WooCommerce.
2. Upload and activate EU Compliance for WooCommerce.
3. Go to WooCommerce → EU Compliance and check the settings.
4. Add the `[eu_withdrawal_button]` shortcode to a page customers can reach during the withdrawal period (for example My Account or a dedicated page), and keep the footer link enabled or link to that page from your footer.
5. Fill in the GPSR fields on your products.

== Frequently Asked Questions ==

= Does this plugin make my shop legally compliant? =

No plugin can promise that. This plugin provides the display mechanics and records described above. Which information you must show, in which language, and for which countries depends on your shop — take advice for your situation.

= Where are withdrawal requests stored? =

Under WooCommerce → Withdrawal requests, and emailed to the customer (dated confirmation) and to your notification address. Email delivery uses your site's normal mail setup; if confirmations do not arrive, check your SMTP configuration.

= Why does the Omnibus line not show yet? =

The plugin records prices from installation onwards. The line shows on sale products once a lowest price from the last 30 days exists and differs from the current sale price.

= Does the plugin contact any external service? =

No. Everything runs on your site; the only emails sent are the withdrawal confirmation and notification through WordPress mail.

== External services ==

This plugin does not connect to any external service. It sends email only through your own WordPress installation.

== Screenshots ==

1. Withdrawal button and form on a shop page.
2. Product page with legal-guarantee badge, Omnibus lowest price and Product safety tab.
3. Settings screen under WooCommerce → EU Compliance.

== Changelog ==

= 1.0.0 =
* Initial release: withdrawal button with two-step form and dated email confirmation, legal-guarantee badge, Omnibus 30-day lowest-price display, GPSR product-safety fields.
