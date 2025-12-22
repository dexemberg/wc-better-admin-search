# WooCommerce Better Admin Search

Tired of WooCommerce admin search missing your products? This plugin fixes the broken search and makes it work the way you expect. Fast. Accurate. Finally.

## Features

- Search by product title, ID, and SKU
- Search in product variations (optional)
- Configurable sort order (newest/oldest/alphabetical)
- Partial match support (search "blue shirt" finds "Blue Cotton Shirt")
- Customizable results limit
- Full translation support (i18n ready)

**⚠️ Note:** May conflict with other admin search plugins - disable them before activating this one.

## Where It Works
- **Products page** (`/wp-admin/edit.php?post_type=product`) – the main product list (Products → All Products)
- **AJAX searches** – order pages, upsells, cross-sells, grouped products
- **Downloadable product permissions** – when adding downloads to orders
- Products → Reviews  → Search for a product...

## Performance Optimized
- Zero impact on frontend (admin-only plugin)
- Direct SQL queries instead of multiple WP_Query calls
- Smart use of EXISTS subqueries for variation searches
- Configurable result limits to prevent database overload

## Installation

### From WordPress.org
1. Go to **Plugins → Add New**
2. Search for "WooCommerce Better Admin Search"
3. Click **Install Now** → **Activate**
4. Done! Search now works properly.

### Manual Installation
1. Download the plugin zip file
2. Go to **Plugins → Add New → Upload Plugin**
3. Choose the `wc-better-admin-search.zip` file and click **Install Now**
4. Activate the plugin
5. Optionally, configure settings at **WooCommerce → Better Admin Search Settings**

## Settings

Access settings from the plugin's Settings link in the Plugins page.

**AJAX Search** (for orders, upsells, cross-sells):
- Enable/disable search in variations
- Set results limit (default: 30)

**Products Page**:
- Sort order: newest first, oldest first, or alphabetical
- Results limit (default: no limit)

## Languages

The plugin includes translations for 9 languages:

| Language | Code | File |
|----------|------|------|
| 🇪🇸 Spanish | es_ES | wc-better-admin-search-es_ES.po |
| 🇩🇪 German | de_DE | wc-better-admin-search-de_DE.po |
| 🇫🇷 French | fr_FR | wc-better-admin-search-fr_FR.po |
| 🇮🇹 Italian | it_IT | wc-better-admin-search-it_IT.po |
| 🇵🇱 Polish | pl_PL | wc-better-admin-search-pl_PL.po |
| 🇷🇺 Russian | ru_RU | wc-better-admin-search-ru_RU.po |
| 🇸🇦 Arabic | ar_SA | wc-better-admin-search-ar.po |
| 🇨🇳 Chinese (Simplified) | zh_CN | wc-better-admin-search-zh_CN.po |
| 🇮🇳 Hindi | hi_IN | wc-better-admin-search-hi_IN.po |

## FAQ

**Does this replace the default WooCommerce admin search?**
Yes — completely.

**Does it modify frontend search?**
No. The plugin affects only the admin dashboard.

**Is it safe for large stores?**
Yes. It’s optimized for large product catalogs

## Requirements

- WordPress 6.0+
- PHP 7.4+
- WooCommerce 8.0+

## Compatibility

Tested with WooCommerce up to 10.4.2

## License

GPLv2 or later

## Changelog

### 1.0.0 (2024-12-21)
- Initial release