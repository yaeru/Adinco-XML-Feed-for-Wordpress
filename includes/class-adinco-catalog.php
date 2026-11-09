<?php
if (!defined('ABSPATH')) {
    exit;
}

class Adinco_Catalog {

    public static function init() {
        add_shortcode('adinco_catalogo', array(__CLASS__, 'render_catalog'));
    }

    public static function render_catalog($atts) {
        $atts = shortcode_atts(array(
            'por_pagina' => 6,
        ), $atts, 'adinco_catalogo');

        $properties = Adinco_Cache::get_properties();
        if (empty($properties)) {
            return '<p>No hay propiedades disponibles en este momento.</p>';
        }

        // --- Captura de filtros (Soporte Pretty URLs + GET) ---
        $qv_operacion = get_query_var('adinco_operacion');
        $qv_tipo      = get_query_var('adinco_tipo');

        $tipos_disponibles = array_unique(array_column($properties, 'property_type'));
        $operaciones_disponibles = array_unique(array_column($properties, 'type'));
        sort($tipos_disponibles);
        sort($operaciones_disponibles);

        // Si la URL amigable trae 1 solo parámetro, detectamos si es Operación o Tipo (Blindado contra arrays)
        if ($qv_operacion && empty($qv_tipo)) {
            $val_clean = is_scalar($qv_operacion) ? sanitize_text_field((string)$qv_operacion) : '';
            $es_operacion = false;
            if ($val_clean !== '') {
                foreach ($operaciones_disponibles as $op) {
                    if (self::slugify($op) === self::slugify($val_clean)) {
                        $qv_operacion = $op;
                        $es_operacion = true;
                        break;
                    }
                }
                if (!$es_operacion) {
                    foreach ($tipos_disponibles as $t) {
                        if (self::slugify($t) === self::slugify($val_clean)) {
                            $qv_tipo = $t;
                            break;
                        }
                    }
                    $qv_operacion = '';
                }
            }
        }

        $filtro_busqueda = isset($_GET['adinco_busqueda']) ? sanitize_text_field($_GET['adinco_busqueda']) : '';

        // Unificamos el tipo de manera segura para que siempre sea un array plano de strings
        $filtro_tipo = array();
        if (!empty($qv_tipo)) {
            foreach ((array)$qv_tipo as $qvt) {
                if (!is_scalar($qvt)) continue;
                $str_qvt = (string)$qvt;
                foreach ($tipos_disponibles as $t) {
                    if (self::slugify($t) === self::slugify($str_qvt) && !in_array($t, $filtro_tipo, true)) {
                        $filtro_tipo[] = $t;
                        break;
                    }
                }
            }
        }
        if (!empty($_GET['adinco_tipo'])) {
            foreach ((array)$_GET['adinco_tipo'] as $_t) {
                if (!is_scalar($_t)) continue;
                $sanitized_t = sanitize_text_field((string)$_t);
                if (!in_array($sanitized_t, $filtro_tipo, true)) {
                    $filtro_tipo[] = $sanitized_t;
                }
            }
        }

        $filtro_operacion = is_scalar($qv_operacion) && !empty($qv_operacion) ? sanitize_text_field((string)$qv_operacion) : (isset($_GET['adinco_operacion']) ? sanitize_text_field($_GET['adinco_operacion']) : '');
        $filtro_moneda    = isset($_GET['adinco_moneda']) ? sanitize_text_field($_GET['adinco_moneda']) : '';
        $raw_desde        = isset($_GET['adinco_desde']) ? sanitize_text_field($_GET['adinco_desde']) : '';
        $raw_hasta        = isset($_GET['adinco_hasta']) ? sanitize_text_field($_GET['adinco_hasta']) : '';
        $filtro_desde     = ($raw_desde !== '') ? (float)str_replace(',', '.', $raw_desde) : null;
        $filtro_hasta     = ($raw_hasta !== '') ? (float)str_replace(',', '.', $raw_hasta) : null;

        // --- Filtros del bloque "Más filtros" ---
        $filtro_ambientes  = isset($_GET['adinco_ambientes']) ? sanitize_text_field($_GET['adinco_ambientes']) : '';
        $filtro_banos      = isset($_GET['adinco_banos']) ? sanitize_text_field($_GET['adinco_banos']) : '';

        $filtro_servicios = array();
        if (!empty($_GET['adinco_servicio'])) {
            foreach ((array) $_GET['adinco_servicio'] as $_s) {
                $filtro_servicios[] = sanitize_text_field($_s);
            }
        }

        $filtro_fecha      = isset($_GET['adinco_fecha']) ? sanitize_text_field($_GET['adinco_fecha']) : '';
        $filtro_antiguedad = isset($_GET['adinco_antiguedad']) ? sanitize_text_field($_GET['adinco_antiguedad']) : '';
        $filtro_condicion  = isset($_GET['adinco_condicion']) ? sanitize_text_field($_GET['adinco_condicion']) : '';

        $th_today  = strtotime('today');
        $th_ayer   = strtotime('yesterday');
        $th_semana = strtotime('-7 days');

        $filtered = array_filter($properties, function($prop) use ($filtro_busqueda, $filtro_tipo, $filtro_operacion, $filtro_moneda, $filtro_desde, $filtro_hasta, $filtro_ambientes, $filtro_banos, $filtro_servicios, $filtro_fecha, $filtro_antiguedad, $filtro_condicion, $th_today, $th_ayer, $th_semana) {
            if (!empty($filtro_tipo)) {
                $match_tipo = false;
                foreach ($filtro_tipo as $ft) {
                    if (self::slugify($prop['property_type'] ?? '') === self::slugify($ft)) {
                        $match_tipo = true;
                        break;
                    }
                }
                if (!$match_tipo) return false;
            }

            if (!empty($filtro_operacion) && self::slugify($prop['type'] ?? '') !== self::slugify($filtro_operacion)) {
                return false;
            }

            if (!empty($filtro_busqueda)) {
                $haystack = strtolower(
                    (isset($prop['city']) ? $prop['city'] : '') . ' ' .
                    (isset($prop['neighborhood']) ? $prop['neighborhood'] : '') . ' ' .
                    (isset($prop['region']) ? $prop['region'] : '') . ' ' .
                    (isset($prop['address']) ? $prop['address'] : '')
                );
                if (strpos($haystack, strtolower(trim($filtro_busqueda))) === false) {
                    return false;
                }
            }

            if (($filtro_moneda === 'ARS' || $filtro_moneda === 'USD') && ($prop['price']['currency'] ?? '') !== $filtro_moneda) {
                return false;
            }
            $precio = (float)($prop['price']['value'] ?? 0);
            if ($filtro_desde !== null && $precio < $filtro_desde) {
                return false;
            }
            if ($filtro_hasta !== null && $precio > $filtro_hasta) {
                return false;
            }

            if ($filtro_ambientes !== '' && (string)($prop['rooms'] ?? '') !== (string)$filtro_ambientes) {
                return false;
            }
            if ($filtro_banos !== '' && (string)($prop['bathrooms'] ?? '') !== (string)$filtro_banos) {
                return false;
            }
            if (!empty($filtro_servicios) && !array_intersect($filtro_servicios, (array) ($prop['services'] ?? array()))) {
                return false;
            }
            if ($filtro_condicion !== '' && ($prop['condition'] ?? '') !== $filtro_condicion) {
                return false;
            }

            if ($filtro_fecha !== '') {
                $fecha_ts = strtotime($prop['date'] ?? '');
                if ($fecha_ts === false) return false;
                if ($filtro_fecha === 'hoy' && $fecha_ts < $th_today) return false;
                if ($filtro_fecha === 'ayer' && $fecha_ts < $th_ayer) return false;
                if ($filtro_fecha === 'semana' && $fecha_ts < $th_semana) return false;
            }

            if ($filtro_antiguedad !== '') {
                $old_value = isset($prop['old']) ? (int)$prop['old'] : 0;
                if ($filtro_antiguedad === 'o1' && $old_value >= 5) return false;
                if ($filtro_antiguedad === 'o2' && ($old_value < 5 || $old_value >= 10)) return false;
                if ($filtro_antiguedad === 'o3' && ($old_value < 10 || $old_value >= 20)) return false;
                if ($filtro_antiguedad === 'o4' && $old_value < 20) return false;
            }

            return true;
        });

        $monedas_options = array();
        foreach ($properties as $p) {
            $cod = isset($p['price']['currency']) ? trim($p['price']['currency']) : '';
            if ($cod !== '') {
                $monedas_options[$cod] = true;
            }
        }
        ksort($monedas_options);

        $moneda_labels = array('ARS' => 'Pesos (ARS)', 'USD' => 'USD');

        $ambientes_opciones = array();
        $banos_opciones = array();
        $condiciones_opciones = array();
        $servicios_opciones = array();
        foreach ($properties as $prop) {
            if (isset($prop['rooms']) && $prop['rooms'] !== '') {
                $ambientes_opciones[(string)$prop['rooms']] = true;
            }
            if (isset($prop['bathrooms']) && $prop['bathrooms'] !== '') {
                $banos_opciones[(string)$prop['bathrooms']] = true;
            }
            if (isset($prop['condition']) && $prop['condition'] !== '') {
                $condiciones_opciones[$prop['condition']] = true;
            }
            foreach ((array)($prop['services'] ?? array()) as $s) {
                if (is_string($s) && $s !== '') {
                    $servicios_opciones[$s] = true;
                }
            }
        }
        $ambientes_opciones = array_keys($ambientes_opciones);
        $banos_opciones = array_keys($banos_opciones);
        $condiciones_opciones = array_keys($condiciones_opciones);
        $servicios_opciones = array_keys($servicios_opciones);
        usort($ambientes_opciones, function ($a, $b) { return (int)$a - (int)$b; });
        usort($banos_opciones, function ($a, $b) { return (int)$a - (int)$b; });
        sort($condiciones_opciones);
        sort($servicios_opciones);

        $has_more = ($filtro_ambientes !== '' || $filtro_banos !== '' || !empty($filtro_servicios)
            || $filtro_fecha !== '' || $filtro_antiguedad !== '' || $filtro_condicion !== '');
        $has_precio = ($filtro_moneda !== '' || $filtro_desde !== null || $filtro_hasta !== null);
        $has_filters = ($filtro_busqueda !== '' || !empty($filtro_tipo) || $filtro_operacion !== ''
            || $has_precio || $has_more);

        if (empty($filtered)) { $filtered = array(); }

        $per_page = intval($atts['por_pagina']);
        $current_page = isset($_GET['paged_adinco']) ? max(1, intval($_GET['paged_adinco'])) : 1;
        $total_items = count($filtered);
        $total_pages = ceil($total_items / $per_page);
        
        $offset = ($current_page - 1) * $per_page;
        $paginated_properties = array_slice($filtered, $offset, $per_page, true);

        $current_url = remove_query_arg('paged_adinco');

        ob_start();
        ?>
        <div class="adinco-catalog-container">
            <form method="get" action="<?php echo esc_url(home_url('/propiedades/')); ?>" class="adinco-filters-form">

                <!-- 1. Buscador ciudad / barrio -->
                <div class="adinco-filter-group adinco-filter-search">
                    <label for="adinco_busqueda">Ciudad o barrio</label>
                    <input type="search" name="adinco_busqueda" id="adinco_busqueda"
                           placeholder="Ej: Palermo, Recoleta..."
                           value="<?php echo esc_attr($filtro_busqueda); ?>">
                </div>

                <!-- 2. Operación -->
                <div class="adinco-filter-group adinco-drop adinco-drop--one" data-filter="operacion">
                    <span class="adinco-drop-label">Operación</span>
                    <button type="button" class="adinco-drop-trigger" aria-haspopup="listbox" aria-expanded="false">
                        <span class="adinco-drop-value"><?php echo $filtro_operacion !== '' ? esc_html($filtro_operacion) : 'Operación'; ?></span>
                        <span class="adinco-drop-chev" aria-hidden="true"></span>
                    </button>
                    <div class="adinco-drop-panel" hidden>
                        <div class="adinco-drop-options" role="listbox">
                            <label class="adinco-opt"><input type="radio" name="adinco_operacion" value="" <?php checked($filtro_operacion, ''); ?>> <span>Todas</span></label>
                            <?php foreach ($operaciones_disponibles as $op): ?>
                                <label class="adinco-opt"><input type="radio" name="adinco_operacion" value="<?php echo esc_attr($op); ?>" <?php checked(strcasecmp($filtro_operacion, $op) === 0, true); ?>> <span><?php echo esc_html($op); ?></span></label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- 3. Tipo de propiedad -->
                <div class="adinco-filter-group adinco-drop" data-filter="tipo">
                    <span class="adinco-drop-label">Tipo de Propiedad</span>
                    <button type="button" class="adinco-drop-trigger" aria-haspopup="listbox" aria-expanded="false">
                        <span class="adinco-drop-value"><?php echo !empty($filtro_tipo) ? esc_html(implode(', ', $filtro_tipo) . ' (' . count($filtro_tipo) . ')') : 'Tipo de Propiedad'; ?></span>
                        <span class="adinco-drop-chev" aria-hidden="true"></span>
                    </button>
                    <div class="adinco-drop-panel" hidden>
                        <div class="adinco-drop-options" role="group">
                            <?php foreach ($tipos_disponibles as $t): ?>
                                <label class="adinco-opt"><input type="checkbox" name="adinco_tipo[]" value="<?php echo esc_attr($t); ?>" <?php checked(in_array($t, $filtro_tipo, true), true); ?>> <span><?php echo esc_html($t); ?></span></label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- 4. Precio -->
                <div class="adinco-filter-group adinco-drop" data-filter="precio">
                    <span class="adinco-drop-label">Precio</span>
                    <button type="button" class="adinco-drop-trigger" aria-haspopup="true" aria-expanded="false">
                        <span class="adinco-drop-value"><?php echo $has_precio ? 'Aplicado' : 'Precio'; ?></span>
                        <span class="adinco-drop-chev" aria-hidden="true"></span>
                    </button>
                    <div class="adinco-drop-panel adinco-price-panel" hidden>
                        <div class="adinco-price-currency">
                            <?php foreach ($monedas_options as $cod => $true): ?>
                                <label>
                                    <input type="radio" name="adinco_moneda" value="<?php echo esc_attr($cod); ?>" <?php checked($filtro_moneda, $cod); ?>>
                                    <?php echo esc_html(isset($moneda_labels[$cod]) ? $moneda_labels[$cod] : $cod); ?>
                                </label>
                            <?php endforeach; ?>
                            <label>
                                <input type="radio" name="adinco_moneda" value="" <?php checked($filtro_moneda, ''); ?>>
                                Ambas
                            </label>
                        </div>
                        <div class="adinco-price-range">
                            <input type="number" name="adinco_desde" min="0" step="any" placeholder="Desde" value="<?php echo esc_attr($raw_desde); ?>">
                            <input type="number" name="adinco_hasta" min="0" step="any" placeholder="Hasta" value="<?php echo esc_attr($raw_hasta); ?>">
                        </div>
                    </div>
                </div>

                <!-- 5. Más filtros -->
                <div class="adinco-filter-group adinco-drop" data-filter="more">
                    <span class="adinco-drop-label">Más filtros</span>
                    <button type="button" class="adinco-drop-trigger" aria-haspopup="true" aria-expanded="false">
                        <span class="adinco-drop-value"><?php echo $has_more ? 'Aplicado' : 'Más filtros'; ?></span>
                        <span class="adinco-drop-chev" aria-hidden="true"></span>
                    </button>
                    <div class="adinco-drop-panel adinco-more-panel" hidden>
                        <div class="adinco-more-field">
                            <label for="adinco_ambientes">Ambientes</label>
                            <select name="adinco_ambientes" id="adinco_ambientes">
                                <option value="">Cualquiera</option>
                                <?php foreach ($ambientes_opciones as $a): ?>
                                    <option value="<?php echo esc_attr($a); ?>" <?php selected($filtro_ambientes, $a); ?>><?php echo esc_html($a); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="adinco-more-field">
                            <label for="adinco_banos">Baños</label>
                            <select name="adinco_banos" id="adinco_banos">
                                <option value="">Cualquiera</option>
                                <?php foreach ($banos_opciones as $b): ?>
                                    <option value="<?php echo esc_attr($b); ?>" <?php selected($filtro_banos, $b); ?>><?php echo esc_html($b); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="adinco-more-field">
                            <label for="adinco_condicion">Condición</label>
                            <select name="adinco_condicion" id="adinco_condicion">
                                <option value="">Cualquiera</option>
                                <?php foreach ($condiciones_opciones as $c): ?>
                                    <option value="<?php echo esc_attr($c); ?>" <?php selected($filtro_condicion, $c); ?>><?php echo esc_html($c); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="adinco-more-field adinco-more-field--full">
                            <span class="adinco-more-label">Servicio</span>
                            <div class="adinco-servicios-groups">
                                <?php foreach ($servicios_opciones as $s): ?>
                                    <label class="adinco-opt adinco-servicio">
                                        <input type="checkbox" name="adinco_servicio[]" value="<?php echo esc_attr($s); ?>" <?php checked(in_array($s, $filtro_servicios, true), true); ?>>
                                        <span><?php echo esc_html($s); ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="adinco-more-field adinco-more-field--full">
                            <span class="adinco-more-label">Fecha de publicación</span>
                            <div class="adinco-radio-row">
                                <label><input type="radio" name="adinco_fecha" value="" <?php checked($filtro_fecha, ''); ?>> Cualquiera</label>
                                <label><input type="radio" name="adinco_fecha" value="ayer" <?php checked($filtro_fecha, 'ayer'); ?>> Desde ayer</label>
                                <label><input type="radio" name="adinco_fecha" value="hoy" <?php checked($filtro_fecha, 'hoy'); ?>> Hoy</label>
                                <label><input type="radio" name="adinco_fecha" value="semana" <?php checked($filtro_fecha, 'semana'); ?>> Última semana</label>
                            </div>
                        </div>
                        <div class="adinco-more-field adinco-more-field--full">
                            <label for="adinco_antiguedad">Antigüedad</label>
                            <select name="adinco_antiguedad" id="adinco_antiguedad">
                                <option value="">Cualquiera</option>
                                <option value="o1" <?php selected($filtro_antiguedad, 'o1'); ?>>Hasta 5 años</option>
                                <option value="o2" <?php selected($filtro_antiguedad, 'o2'); ?>>De 5 a 10 años</option>
                                <option value="o3" <?php selected($filtro_antiguedad, 'o3'); ?>>De 10 a 20 años</option>
                                <option value="o4" <?php selected($filtro_antiguedad, 'o4'); ?>>Más de 20 años</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="adinco-filter-submit">
                    <button type="submit" class="adinco-btn-filter">Filtrar</button>
                    <?php if ($has_filters):
                        $clean_url = home_url('/propiedades/');
                    ?>
                        <a href="<?php echo esc_url($clean_url); ?>" class="adinco-btn-reset">Limpiar</a>
                    <?php endif; ?>
                </div>
            </form>

            <div class="adinco-results-count">
                <p>Se encontraron <strong><?php echo $total_items; ?></strong> propiedades.</p>
            </div>

            <?php if (empty($paginated_properties)): ?>
                <p class="adinco-no-results">No se encontraron propiedades con los filtros seleccionados.</p>
            <?php else: ?>
                <div class="adinco-grid" style="--adinco-cols: 3;">
                    <?php foreach ($paginated_properties as $prop): ?>
                        <?php include ADINCO_PATH . 'includes/template-parts/adinco-prop-card.php'; ?>
                    <?php endforeach; ?>
                </div>

                <!-- Paginación Inteligente -->
                <?php if ($total_pages > 1): ?>
                    <div class="adinco-pagination">
                        <?php
                        $range = 2;
                        $show_dots = false;

                        if ($current_page > 1): ?>
                            <a href="<?php echo esc_url(add_query_arg('paged_adinco', $current_page - 1, $current_url)); ?>" class="adinco-page-num prev">&laquo;</a>
                        <?php endif;

                        for ($i = 1; $i <= $total_pages; $i++):
                            if ($i == 1 || $i == $total_pages || ($i >= $current_page - $range && $i <= $current_page + $range)):
                                $active_class = ($i === $current_page) ? 'active' : '';
                                $page_url = add_query_arg('paged_adinco', $i, $current_url);
                                ?>
                                <a href="<?php echo esc_url($page_url); ?>" class="adinco-page-num <?php echo $active_class; ?>">
                                    <?php echo $i; ?>
                                </a>
                                <?php
                                $show_dots = true;
                            elseif ($show_dots):
                                echo '<span class="adinco-page-dots">...</span>';
                                $show_dots = false;
                            endif;
                        endfor;

                        if ($current_page < $total_pages): ?>
                            <a href="<?php echo esc_url(add_query_arg('paged_adinco', $current_page + 1, $current_url)); ?>" class="adinco-page-num next">&raquo;</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Normaliza un texto a un "slug" para comparar valores de catálogo:
     * minúsculas, sin acentos/ñ, guiones en vez de espacios y sin signos.
     * Galpón -> galpon | Fondo de Comercio -> fondo-de-comercio.
     */
    private static function slugify($str) {
        $str = strtolower(trim((string) $str));
        $map = array(
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u',
            'ü' => 'u', 'ñ' => 'n',
            'Á' => 'a', 'É' => 'e', 'Í' => 'i', 'Ó' => 'o', 'Ú' => 'u',
            'Ü' => 'u', 'Ñ' => 'n',
        );
        $str = strtr($str, $map);
        $str = preg_replace('/[^a-z0-9\s-]+/u', '', $str);
        $str = preg_replace('/[\s]+/', '-', trim($str));
        return trim($str, '-');
    }
}