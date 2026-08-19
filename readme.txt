=== Free Shipping Meter ===
Contributors: poseidonas
Tags: woocommerce, free shipping, cart, progress bar, blocks
Requires at least: 6.7
Tested up to: 7.0
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Tells the customer how much more is needed for free shipping, read from the shipping zone that applies and counted the way WooCommerce counts it.

== Description ==

Measured on WooCommerce 11.0.1: the core says nothing about how much is missing. There is no function, no hook and no template for it. What it does have is a precise rule for when free shipping is due, in WC_Shipping_Free_Shipping::is_available().

That rule is where most free shipping bars go wrong. It uses get_displayed_subtotal() minus the discount, and minus the discount tax when prices include tax, and the ignore_discounts option is a setting on each method rather than on the store. A bar that reads get_cart_contents_total() disagrees with WooCommerce the moment a coupon is applied. This plugin uses the same lines the core uses, and was checked against is_available() across seven combinations of threshold, coupon and ignore_discounts: seven agreements out of seven.

The second thing most bars get wrong is the threshold itself. A number typed into a plugin setting is a copy of the truth that goes stale the day you change your shipping. This plugin reads the free shipping methods of the zone matching the customer's package, so a shop with 50 for Greece and 120 for Europe gets the right sentence in both without configuring anything twice.

Where a zone has no free shipping, or gives it only with a coupon, there is nothing to count towards and the meter stays quiet rather than inventing a number. A fallback amount can be set for shops that give free shipping some other way, and a table under the settings shows every zone, what it requires, and what the meter will therefore show.

Appears on the cart and checkout, on the classic pages and on the blocks alike, and optionally on the product page, in the mini cart, and as a bar across the site. On the blocks it updates as the cart changes with no page reload. There is also a shortcode.

The progress bar is the browser's own progress element, so it takes the colours of your theme instead of importing someone else's.

The plugin reports its installation URL to the author on activation, on deactivation and once a week for support and update purposes. The reporting address is empty by default, so nothing is sent. No customer, cart or order data is ever sent to the author. Define ICXCNIKA_REGISTRY_DISABLE as true in wp-config.php to turn the reporting off.

Updates are delivered from GitHub Releases.

== Installation ==

1. Upload the plugin folder to wp-content/plugins or install the zip from Plugins > Add New > Upload Plugin.
2. Activate the plugin.
3. Open WooCommerce > Settings > Shipping > Free shipping meter and check the table of what each zone offers.

== Frequently Asked Questions ==

= Do I have to type the amount anywhere? =

No. It is read from your shipping zones. The setting for an amount exists only as a fallback for zones that offer nothing, and leaving it empty is the honest choice.

= Does it work with the cart and checkout blocks? =

Yes, and it updates live as the cart changes. No build step is involved: the data comes through a Store API extension and a small script reads it.

= What happens in a country where I do not offer free shipping? =

The meter says nothing there. It will not promise something your shipping settings do not give.

= Will it match what WooCommerce actually does with a coupon in the cart? =

Yes. It uses the same calculation, including the per-method ignore_discounts setting.

= Can I change the wording? =

Yes, with {remaining}, {threshold} and {total} placeholders, in both the progress and the reached messages.

== Changelog ==

= 1.0.0 =
* Initial release.
