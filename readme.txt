=== Adinco XML Feed Reader ===
Contributors: yaelduckwen
Tags: real estate, properties, xml feed, catalog, map, inmobiliaria, listings
Requires at least: 6.0
Tested up to: 6.6
Requires PHP: 7.4
Stable tag: 1.4.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Import your Adinco CRM XML feed into WordPress: a fast property catalog, live-filter search, list + map views, listing pages and SEO.

== Description ==

Adinco XML Feed Reader turns the Adinco CRM XML feed into a modern, fast real-estate catalog on any WordPress theme. Listings are cached locally as JSON so visitors never hit the CRM, and are exposed through a searchable catalog, Gutenberg blocks and shortcodes.

**Main features**

* **XML → JSON cache** with automatic cron sync (hourly, 12h or daily) and a manual sync button.
* **Property catalog** with responsive cards, smart pagination and a results counter.
* **Live-filter search** with instant AJAX updates (no page reload).
* Filters: text, operation, type (multi), service (multi), currency, price range, bedrooms, bathrooms, condition, published date and age.
* **Friendly URLs** such as `/propiedades/{operation}/{type}/`.
* Active-filter badge and a Clear button shown only when needed.
* **Off-canvas filter UI on mobile**, single-row bar on desktop.
* **List + Map view** using Leaflet + OpenStreetMap (no API key) with marker clustering.
* Map popups with thumbnail, title, price, address and a link to the property.
* **Property page** at `/propiedad/{id}/` with gallery lightbox, videos, location map and a WhatsApp/email/phone contact card.
* **Gutenberg blocks**: Properties grid and Property Search.
* **Shortcodes**: `[adinco_catalogo]` and `[adinco_propiedades]`.
* **SEO**: friendly URLs, dynamic titles/meta and a property sitemap provider.
* **Theming**: `--adinco-*` CSS tokens that inherit from Astra with fallbacks; works with any theme.
* **Performance**: local cache, lazy map and debounced AJAX with request cancellation.

== Installation ==

1. Upload the `adinco-xml-feed` folder to `/wp-content/plugins/`, or install the ZIP from Plugins → Add New → Upload Plugin.
2. Activate the plugin.
3. Go to **Settings → Adinco XML Feed**, paste your Adinco XML feed URL and choose a sync interval.
4. Click **Sync now** (or wait for the first cron run).
5. Create a page (e.g. `/propiedades/`) and add the `[adinco_catalogo]` shortcode, or use the Gutenberg blocks.

== Frequently Asked Questions ==

= Do I need an API key for the map? =
No. The map uses Leaflet with OpenStreetMap tiles, so no API key is required.

= Where is the data stored? =
In a local JSON cache generated from the XML feed. Visitors never query the CRM directly.

= Can I use it with any theme? =
Yes. It is theme-agnostic and ships with design tokens that optionally inherit from Astra.

= Does the search work without JavaScript? =
Yes. The form falls back to a normal server-side submit/navigation.

= How do I change the sync frequency? =
In Settings → Adinco XML Feed, pick hourly, every 12 hours or daily.

== Screenshots ==

1. Property catalog in list view.
2. Live-filter search bar.
3. Map view with clustered markers and a property popup.
4. Single property page with gallery, map and contact card.
5. Gutenberg "Property Search" block.

== Changelog ==

= 1.4.0 =
* New: **Map view** (Leaflet + OpenStreetMap) with marker clustering and property popups.
* New: List/Map toggle, remembered view preference and `body.adinco-vista-mapa` class.
* New: Click-to-zoom on the map plus a wheel-zoom hint.
* New: Property Search Gutenberg block.
* Improved: Unified live-filter search with friendly URLs and mobile off-canvas UI.
* Improved: Price range with range-currency switch (defaults to ARS).
* Improved: SEO — dynamic titles/meta and property sitemap provider.
* Improved: Performance — lazy map, debounced AJAX with AbortController.

= 1.3.0 =
* New: Video and service import, contact card, gallery lightbox and design tokens.

== Upgrade Notice ==

= 1.4.0 =
Adds a map view with clustering, a Search block and a unified live-filter search with friendly URLs. No manual steps required.
