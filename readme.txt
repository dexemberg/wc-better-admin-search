=== WooCommerce Better Admin Search ===
Contributors: dexemberg
Donate link: https://dexemberg.com/donate
Tags: woocommerce, search, admin, products, sku
Requires at least: 5.8
Tested up to: 6.9
Stable tag: 1.0.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Fixes the broken WooCommerce admin product search. Fast, accurate, full SKU and variation search support.

== Description ==

Tired of WooCommerce admin search missing your products?  
This plugin fixes the broken search and makes it work the way you expect.  
Fast. Accurate. Finally.

**Features:**
* Search by product title, ID, and SKU
* Optional search in product variations
* Configurable sort order (newest / oldest / alphabetical)
* Partial match support (search "blue shirt" finds "Blue Cotton Shirt")
* Customizable results limit
* Fully translation-ready (i18n)

**Note:** May conflict with other admin search plugins. Disable them before activation.

== Screenshots ==

1. AJAX search results - BEFORE/AFTER
2. Product search on All Products page - BEFORE
3. Product search on All Products page - AFTER
4. Plugin settings

== Where It Works ==

* Products → All Products (`/wp-admin/edit.php?post_type=product`)
* AJAX searches in orders (upsells, cross-sells, grouped products)
* Downloadable product permissions selector
* Products → Reviews search field

== Performance ==

* Zero impact on frontend (admin-only plugin)
* Direct optimized SQL queries
* Smart use of EXISTS for variation lookups
* Configurable result limits for large catalogs

== Installation ==

=== From WordPress.org ===
1. Go to **Plugins → Add New**
2. Search for “WooCommerce Better Admin Search”
3. Click **Install Now**
4. Click **Activate**

=== Manual Installation ===
1. Download the plugin ZIP file
2. Go to **Plugins → Add New → Upload Plugin**
3. Upload `wc-better-admin-search.zip`
4. Click **Install Now**
5. Activate the plugin
6. (Optional) Configure settings at **WooCommerce → Better Admin Search Settings**

== Settings ==

**AJAX Search (orders, upsells, cross-sells):**
* Enable / disable variation search
* Adjust results limit (default: 30)

**Products Page:**
* Sort order: newest first, oldest first, alphabetical
* Results limit (default: unlimited)

== Frequently Asked Questions ==

= Does this replace the default WooCommerce admin search? =
Yes. It overrides WooCommerce’s built-in admin search completely.

= Does it modify frontend search? =
No. Only the admin side is affected.

= Is it suitable for large stores? =
Yes. The plugin is optimized for large product catalogs.

== Languages ==

The plugin includes translations for:

* Spanish (es_ES)
* German (de_DE)
* French (fr_FR)
* Italian (it_IT)
* Polish (pl_PL)
* Russian (ru_RU)
* Arabic (ar_SA)
* Chinese Simplified (zh_CN)
* Hindi (hi_IN)

== Requirements ==

* WordPress 5.8+
* PHP 7.4+
* WooCommerce 8.0+

== Compatibility ==

Tested with WooCommerce up to 10.3.6.

== License ==

GPLv2 or later

== Changelog ==

= 1.0.0 =
* Initial release (2024-12-06)