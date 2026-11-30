=== Eco হাট BD ===
Contributors: ecohaatbd
Requires at least: 6.5
Tested up to: 6.8
Requires PHP: 7.4
WC requires at least: 8.0
Stable tag: 1.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Tags: e-commerce, woocommerce, translation-ready, custom-logo

Conversion-focused WooCommerce theme for Eco হাট BD (date palm jaggery), in English and Bangla.

== Description ==

The front page is a single-screen ordering experience:

* Hero copy, starting price, key points, image card with Facebook link, rating and social icons.
* Order panel: choose products (a kg stepper on every product, any mix, info pop-up) → your details → summary → confirm.
* Quantity offers by total weight (default: 2 kg = 10% off, 3 kg = 10% off + free delivery).
* Flat delivery charge (default ৳120), bulk orders (more than 5 kg) routed to a call/WhatsApp quote.
* "Confirm order" creates an on-hold, cash-on-delivery WooCommerce order. Alternatively it can
  add to cart and send customers to WooCommerce checkout.
* Everything is managed in WordPress: products/variations/prices in WooCommerce, copy and
  settings in Appearance → Customize → Eco হাট BD.
* English and Bangla (Bangla by default). Works on its own or with Polylang / WPML.

== Installation ==

1. Install and activate WooCommerce.
2. Appearance → Themes → Add New → Upload Theme → choose ecohaat.zip → Activate.
3. Optional: click "Import sample products" in the admin notice to load the demo catalogue.
4. Appearance → Customize → Eco হাট BD: set phone, WhatsApp, social links, image, offers.

== Frequently Asked Questions ==

= How do I add or hide a product category in the order panel? =
Products → Categories → edit the category → tick or untick "Show as a tab in the hero ordering panel".

= Where do the sizes and prices come from? =
WooCommerce variable products (attribute "Pack size": 1 kg, 2 kg, 3 kg) with regular prices and
weights. The panel orders each product in its lightest in-stock pack (normally 1 kg). The quantity
offers are applied on top, by the total weight of all products in the order.

= How do I change the offers? =
Customize → Eco হাট BD → Ordering & delivery → "Quantity offers", one line per tier:
minimum KG | discount % | free delivery (yes/no).

== Changelog ==

= 1.1.0 =
* Product info pop-up, social icons and rating, cash-on-delivery tag, high-contrast offer tags.
* Confirm button activates only when mobile number and address are valid; name is optional.
* Delivery note switches to "free" from 3 kg.

= 1.0.0 =
* First release of the hero ordering experience.
