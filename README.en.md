<p align="center">
  <img src="https://img.shields.io/badge/WordPress-6.x-21759b?logo=wordpress&logoColor=white" alt="WordPress 6.x">
  <img src="https://img.shields.io/badge/PHP-7.4%2B-777bb4?logo=php&logoColor=white" alt="PHP 7.4+">
  <img src="https://img.shields.io/badge/version-1.4.0-54b435" alt="Version 1.4.0">
  <img src="https://img.shields.io/badge/map-Leaflet-199900?logo=leaflet&logoColor=white" alt="Leaflet">
  <img src="https://img.shields.io/badge/license-GPLv2%2B-blue" alt="GPLv2+">
</p>

# Adinco XML Feed Reader

**Bring your Adinco real-estate CRM into WordPress: a property catalog, a live-filter search, list + map views, full listing pages and SEO — all from a single XML feed.**

This plugin reads the **Adinco CRM XML feed**, turns it into a fast local **JSON cache** (so visitors never hit the CRM on each request) and exposes the listings as a **modern, editable catalog** on any WordPress theme. Built for agencies that want a portal-grade search experience without a paid third-party service.

---

## ✨ Key features

### 🔄 Data sync (XML feed → JSON cache)
- Reads the **Adinco XML feed** (URL set in the admin).
- Stores everything in a local **JSON cache**: instant page loads.
- **Automatic sync** via cron: hourly (recommended), every 12 hours or daily.
- **Manual sync** button in the admin (with a success notice).
- Normalizes and translates data (e.g. `For Sale` → *Venta*, `For Rent` → *Alquiler*).
- Imports **photos (with featured), videos, services, extra data, seller info and coordinates**.

### 🏠 Property catalog
- Responsive card grid with image, price, operation/type, address, rooms/baths/area and contact buttons.
- **Smart pagination** (with ellipsis) and a results counter.
- A single **reusable card** across catalog, blocks and shortcodes.

### 🔎 Live-filter search
- Filters: **text (city/neighborhood), Operation, Type (multi), Service (multi), Currency, Price range (min/max), Bedrooms, Bathrooms, Condition, Published date and Age**.
- **Instant AJAX filtering**: results update **without reloading the page**.
- **Friendly URLs** generated automatically: `/propiedades/{operation}/{type}/`.
- Active-filter **badge** and a **Clear** button that shows only when filters are set.
- **Off-canvas UI on mobile**, single-row bar on desktop/tablet.
- Custom dropdowns with a summary label and a **range-currency switch** (defaults to ARS).
- Works from the **home search block** (Search CTA → catalog).
- *Progressive enhancement*: if JS fails, the form submits normally.

### 🗺️ List + Map view
- **List / Map** toggle next to the results counter.
- **Leaflet + OpenStreetMap** map (no API key) with **marker clustering**.
- Shows **every filtered result** (not just the current page) and **auto fits** the map.
- **Per-property popup**: thumbnail, title, price, address and a **View property →** button.
- **Wheel zoom after clicking** the map (doesn't hijack page scroll) with a hint.
- The chosen view is **remembered** across reloads (`localStorage`).
- Adds the **`adinco-vista-mapa`** class to `<body>` while the map is active.

### 📄 Property page (virtual URL)
- Friendly URL **`/propiedad/{id}/`** — no posts created.
- Gallery with **lightbox/modal**, description, features, services, **videos**, location **map**.
- **Contact card** with WhatsApp, email and phone.

### 🧩 Gutenberg blocks
- **Properties (grid)** — `adinco/propiedades-grid`: count, columns, operation, type, currency, order and pagination.
- **Property Search** — `adinco/filtro-busqueda`: drop the search bar on any page (great for the home).

### 🧱 Shortcodes
| Shortcode | Attributes | Use |
|---|---|---|
| `[adinco_catalogo]` | `por_pagina` (e.g. `12`) | Full catalog with filters + list/map |
| `[adinco_propiedades]` | `cantidad` (6), `columnas` (3) | Simple property grid |

### 🔍 SEO
- **Friendly URLs** by operation/type and per property.
- **Dynamic titles and meta description** for catalog pages.
- **Sitemap provider** that registers every property URL.

### 🎨 Design & theming
- **`--adinco-*`** CSS tokens that inherit from **Astra** (`--ast-global-color-*`) with fallbacks, but work on **any theme**.
- Accessible components (ARIA), responsive, with focus states.
- `filemtime`-based asset versions (automatic cache-busting).

### ⚡ Performance
- Local JSON cache (no CRM round-trips).
- **Lazy map**: Leaflet only initializes when the map view opens.
- AJAX with **debounce** and **AbortController**.

---

## 🔌 API / Endpoint

**`GET /wp-json/adinco/v1/resultados`** returns, for the given filters:
- `html`: list grid + pagination.
- `found`: total results.
- `filtros_activos`: number of active filters.
- `markers`: array with `id, lat, lng, price, title, address, city, thumb, url` for **all** results (map).

Accepts the same `adinco_*` params as the form, plus `paged_adinco` and `adinco_per_page`.

---

## ⚙️ Configuration

**Settings → Adinco XML Feed**:
1. **Adinco XML feed URL**.
2. **Sync interval** (hourly / 12 hours / daily).
3. **Manual sync** with one click.

Then add `[adinco_catalogo]` to a page (default `/propiedades/`) and/or use the **Gutenberg blocks** anywhere.

---

## 📦 Requirements

- WordPress 6.x
- PHP 7.4+
- Outbound access to download the XML and (for the map) to the Leaflet CDN and OpenStreetMap tiles.

---

## 🗂️ Structure

```
adinco-xml-feed/
├─ adinco-xml-feed.php          # Bootstrap, enqueue, constants
├─ includes/
│  ├─ class-adinco-cache.php    # XML → JSON cache
│  ├─ class-adinco-rewrites.php # Virtual URLs
│  ├─ class-adinco-admin.php    # Settings + manual sync + cron
│  ├─ class-adinco-filtros.php  # Filter logic (single source)
│  ├─ class-adinco-catalog.php  # Catalog + REST + list/map
│  ├─ class-adinco-block.php    # Gutenberg blocks
│  ├─ class-adinco-shortcode.php
│  ├─ class-adinco-sitemap-*.php
│  └─ template-parts/
├─ templates/single-propiedad.php
└─ assets/ (css, js)
```

---

## 🧾 Changelog (summary)

- **1.4.0** — **Map view** (Leaflet + clustering, popups, click-to-zoom, view persistence and `body.adinco-vista-mapa`). Unified live search with friendly URLs, mobile off-canvas, price range with currency switch, Search block, SEO improvements.
- 1.3.x — Video/service import, contact card, gallery modal, design tokens.

---

## 👤 Author

**Yael Duckwen** — [quierohacertuweb.com](https://quierohacertuweb.com/)

*Built to publish real-estate listings fast, beautifully and painlessly.*
