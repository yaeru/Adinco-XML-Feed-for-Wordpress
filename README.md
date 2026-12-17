<p align="center">
  <img src="https://img.shields.io/badge/WordPress-6.x-21759b?logo=wordpress&logoColor=white" alt="WordPress 6.x">
  <img src="https://img.shields.io/badge/PHP-7.4%2B-777bb4?logo=php&logoColor=white" alt="PHP 7.4+">
  <img src="https://img.shields.io/badge/version-1.4.0-54b435" alt="Versión 1.4.0">
  <img src="https://img.shields.io/badge/mapa-Leaflet-199900?logo=leaflet&logoColor=white" alt="Leaflet">
  <img src="https://img.shields.io/badge/license-GPLv2%2B-blue" alt="GPLv2+">
</p>

# Adinco XML Feed Reader

**Integrá tu CRM inmobiliario Adinco en WordPress: catálogo de propiedades, buscador con filtros en vivo, vista lista + mapa, fichas completas y SEO, todo desde un feed XML.**

Este plugin toma el feed XML de **Adinco CRM**, lo transforma en una caché JSON local (rápida y sin depender del CRM en cada visita) y expone las propiedades como un **catálogo moderno y editable** en cualquier tema de WordPress. Pensado para inmobiliarias que quieren publicar su cartera con una experiencia de búsqueda de nivel portal, sin depender de servicios externos de pago.

---

## ✨ Características principales

### 🔄 Sincronización de datos (feed XML → caché JSON)
- Lee el **feed XML de Adinco** configurando la URL desde el panel.
- Guarda todo en una **caché JSON local**: las visitas no consultan el CRM, la carga es instantánea.
- **Sincronización automática** por cron: cada 1 hora (recomendado), cada 12 horas o una vez al día.
- **Sincronización manual** con un botón en el admin (y aviso de éxito).
- Normaliza y traduce datos: operación (`For Sale` → *Venta*, `For Rent` → *Alquiler*), moneda, precios, etc.
- Importa **fotos (con destacada), videos, servicios, datos extra, vendedor, coordenadas** y fechas.

### 🏠 Catálogo de propiedades
- Grilla de tarjetas responsive con imagen, precio, operación/tipo, dirección, ambientes/baños/superficie y botones de contacto.
- **Paginación inteligente** (con elipsis) y contador de resultados.
- Reutiliza la **misma tarjeta** en el catálogo, los bloques y los shortcodes (un solo look & feel).

### 🔎 Buscador con filtros en vivo
- Filtros: **texto (ciudad/barrio), Operación, Tipo (múltiple), Servicio (múltiple), Moneda, rango de Precio (desde/hasta), Ambientes, Baños, Condición, Fecha de publicación y Antigüedad**.
- **Filtrado instantáneo por AJAX**: los resultados se actualizan **sin recargar la página**.
- **URLs amigables** generadas automáticamente: `/propiedades/{operación}/{tipo}/`.
- **Badge** de cantidad de filtros activos y botón **Limpiar** que aparece solo cuando hay filtros.
- **UI off-canvas en móvil** y barra en una sola fila en desktop/tablet.
- Desplegables propios con resumen ("Venta", "Casa (2)", etc.) y **switch de moneda del rango** (Pesos/Dólares, con Pesos por defecto).
- Funciona aunque el usuario navegue desde el **bloque buscador del home** (CTA "Buscar" → catálogo).
- *Progressive enhancement*: si el JS falla, el formulario hace submit normal.

### 🗺️ Vista Lista + Vista Mapa
- Toggle **Lista / Mapa** junto al contador de resultados.
- **Mapa Leaflet + OpenStreetMap** (sin API key) con **clustering** de pines.
- Muestra **todos los resultados del filtro** (no solo la página visible) y se **re-encuadra** solo.
- **Popup por propiedad**: miniatura, título, precio, dirección y botón **Ver propiedad →** al single.
- **Zoom con rueda tras hacer click** en el mapa (no secuestra el scroll de la página) con aviso.
- La preferencia de vista **se recuerda** entre recargas (`localStorage`).
- Agrega la clase **`adinco-vista-mapa`** al `<body>` cuando el mapa está activo, para estilos condicionales.

### 📄 Ficha de propiedad (URL virtual)
- URL amigable **`/propiedad/{id}/`** sin crear posts ni entradas.
- Galería con **lightbox/modal**, descripción, características, servicios, **videos**, **mapa de la ubicación**.
- **Tarjeta de contacto** con WhatsApp, email y teléfono del vendedor.

### 🧩 Bloques de Gutenberg
- **Propiedades (grid)** — `adinco/propiedades-grid`: cantidad, columnas, operación, tipo, moneda, orden y paginación.
- **Buscador de Propiedades** — `adinco/filtro-busqueda`: insertá la barra de búsqueda en cualquier página (ideal para el home).
- El editor muestra **vista previa real** usando los mismos render callbacks que el front.

### 🧱 Shortcodes
| Shortcode | Atributos | Uso |
|---|---|---|
| `[adinco_catalogo]` | `por_pagina` (ej. `12`) | Catálogo completo con filtros + vista lista/mapa |
| `[adinco_propiedades]` | `cantidad` (6), `columnas` (3) | Grilla simple de propiedades |

### 🔍 SEO
- **URLs amigables** por operación/tipo y por propiedad.
- **Títulos y meta descripción dinámicos** para las páginas de catálogo.
- **Sitemap provider** que registra cada propiedad (`/propiedad/{id}/`) para buscadores.

### 🎨 Diseño y theming
- Tokens CSS **`--adinco-*`** que heredan de **Astra** (`--ast-global-color-*`) con fallbacks, pero el plugin funciona con **cualquier tema**.
- Componentes accesibles (ARIA en desplegables/toggle), responsive y con estados de foco.
- Versiones de assets por `filemtime` (cache-busting automático).

### ⚡ Rendimiento
- Caché JSON local (sin round-trips al CRM).
- Mapa **lazy**: Leaflet recién se inicializa al abrir la vista mapa.
- AJAX con **debounce** y **AbortController** (cancela respuestas viejas).

---

## 🔌 API / Endpoint

**`GET /wp-json/adinco/v1/resultados`**

Devuelve, para los filtros dados:
- `html`: grilla + paginación de la lista.
- `found`: total de resultados.
- `filtros_activos`: cantidad de filtros.
- `markers`: array con `id, lat, lng, price, title, address, city, thumb, url` de **todos** los resultados (para el mapa).

Acepta los mismos parámetros `adinco_*` del formulario (`adinco_operacion`, `adinco_tipo[]`, `adinco_moneda`, `adinco_desde`, `adinco_hasta`, `adinco_busqueda`, `adinco_servicio[]`, etc.) más `paged_adinco` y `adinco_per_page`.

---

## ⚙️ Configuración

**Ajustes → Adinco XML Feed** (panel de administración):
1. **URL del feed XML** de Adinco.
2. **Intervalo de sincronización** (1 hora / 12 horas / diario).
3. **Sincronización manual** con un click.

Luego insertá el catálogo con `[adinco_catalogo]` en una página (por defecto `/propiedades/`) y/o usá los **bloques** de Gutenberg donde quieras.

---

## 📦 Requisitos

- WordPress 6.x
- PHP 7.4+
- Conexión saliente para descargar el XML y (para el mapa) acceso a los CDN de Leaflet y a las tiles de OpenStreetMap.

---

## 🗂️ Estructura

```
adinco-xml-feed/
├─ adinco-xml-feed.php          # Bootstrap, enqueue, constantes
├─ includes/
│  ├─ class-adinco-cache.php    # Descarga XML → caché JSON
│  ├─ class-adinco-rewrites.php # URLs virtuales /propiedad y /propiedades
│  ├─ class-adinco-admin.php    # Ajustes + sync manual + cron
│  ├─ class-adinco-filtros.php  # Lógica de filtros (fuente única)
│  ├─ class-adinco-catalog.php  # Catálogo + REST + vista lista/mapa
│  ├─ class-adinco-block.php    # Bloques Gutenberg
│  ├─ class-adinco-shortcode.php# Shortcode de grilla
│  ├─ class-adinco-sitemap-*.php# Sitemap de propiedades
│  └─ template-parts/           # Tarjeta, contacto, formulario de filtros
├─ templates/single-propiedad.php
└─ assets/ (css, js)
```

---

## 🧾 Changelog (resumen)

- **1.4.0** — Vista **Mapa** (Leaflet + clustering, popups, zoom con click, persistencia de vista y `body.adinco-vista-mapa`). Buscador unificado con filtrado en vivo + URLs amigables, off-canvas móvil, sección de precio con moneda del rango, bloque "Buscador" y mejoras de SEO.
- 1.3.x — Import de videos/servicios, tarjeta de contacto, modal de galería, tokens de diseño.

---

## 👤 Autor

**Yael Duckwen** — [quierohacertuweb.com](https://quierohacertuweb.com/)

*Hecho para publicar carteras inmobiliarias rápido, lindo y sin fricción.*
