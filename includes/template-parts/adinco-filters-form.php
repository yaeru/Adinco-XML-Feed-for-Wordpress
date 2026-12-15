<?php
/**
 * Adinco - Formulario de filtros (partial reutilizable).
 *
 * Lo usan tanto el shortcode del catálogo como el bloque de búsqueda.
 * Espera $ad (instancia de Adinco_Filtros) y opcionalmente $adinco_form_action.
 *
 * Estructura para responsive:
 *  - En escritorio todo vive en una sola barra (top + fields en fila).
 *  - En mobile, la parte "siempre visible" (.adinco-filters-top: búsqueda,
 *    operación y tipo) queda fuera del off-canvas, y el resto (precio,
 *    más filtros y aplicar) se abre al pulsar "Filtros".
 */
if (!defined('ABSPATH')) {
    exit;
}
if (empty($ad) || !($ad instanceof Adinco_Filtros)) {
    return;
}

$adinco_form_action = isset($adinco_form_action) ? $adinco_form_action : home_url('/propiedades/');
$adinco_show_submit = isset($adinco_show_submit) ? (bool) $adinco_show_submit : false;

$a = $ad; // alias corto
?>
<form method="get" action="<?php echo esc_url($adinco_form_action); ?>" class="adinco-filters-form">

    <!--  BARRA SUPERIOR (visible siempre, sobre todo en mobile) -->
    <div class="adinco-filters-top">

        <!-- 1. Operación (dropdown con radios) -->
        <div class="adinco-filter-group adinco-drop adinco-drop--one" data-filter="operacion">
            <span class="adinco-drop-label">Operación</span>
            <button type="button" class="adinco-drop-trigger" aria-haspopup="listbox" aria-expanded="false">
                <span class="adinco-drop-value"><?php echo $a->filtro_operacion !== '' ? esc_html($a->filtro_operacion) : 'Operación'; ?></span>
                <span class="adinco-drop-chev" aria-hidden="true"></span>
            </button>
            <div class="adinco-drop-panel" hidden>
                <div class="adinco-drop-options" role="listbox">
                    <label class="adinco-opt"><input type="radio" name="adinco_operacion" value="" <?php checked($a->filtro_operacion, ''); ?>> <span>Todas</span></label>
                    <?php foreach ($a->operaciones_disponibles as $op): ?>
                        <label class="adinco-opt"><input type="radio" name="adinco_operacion" value="<?php echo esc_attr($op); ?>" <?php checked(strcasecmp($a->filtro_operacion, $op) === 0, true); ?>> <span><?php echo esc_html($op); ?></span></label>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- 2. Tipo de propiedad (dropdown con checkboxes, multi) -->
        <div class="adinco-filter-group adinco-drop" data-filter="tipo">
            <span class="adinco-drop-label">Tipo de Propiedad</span>
            <button type="button" class="adinco-drop-trigger" aria-haspopup="listbox" aria-expanded="false">
                <span class="adinco-drop-value"><?php echo !empty($a->filtro_tipo) ? esc_html(implode(', ', $a->filtro_tipo) . ' (' . count($a->filtro_tipo) . ')') : 'Tipo de Propiedad'; ?></span>
                <span class="adinco-drop-chev" aria-hidden="true"></span>
            </button>
            <div class="adinco-drop-panel" hidden>
                <div class="adinco-drop-options" role="group">
                    <?php foreach ($a->tipos_disponibles as $t): ?>
                        <label class="adinco-opt"><input type="checkbox" name="adinco_tipo[]" value="<?php echo esc_attr($t); ?>" <?php checked(in_array($t, $a->filtro_tipo, true), true); ?>> <span><?php echo esc_html($t); ?></span></label>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- 3. Buscador ciudad / barrio -->
        <div class="adinco-filter-group adinco-filter-search">
            <label for="adinco_busqueda">Ciudad o barrio</label>
            <input type="search" name="adinco_busqueda" id="adinco_busqueda"
                   placeholder="Ciudad o barrio..."
                   value="<?php echo esc_attr($a->filtro_busqueda); ?>">
        </div>

        <!-- 4. Acciones móviles: Filtros (abre off-canvas) + Limpiar (si hay filtros) -->
        <div class="adinco-filters-top-actions">
            <button type="button" class="adinco-filters-toggle adinco-btn adinco-btn-m" aria-expanded="false" aria-controls="adinco-filters-fields">
                <span class="adinco-filters-toggle-label">Filtros</span>
                <?php if ($a->filtros_activos): ?>
                    <span class="adinco-filters-badge"><?php echo esc_html($a->filtros_activos); ?></span>
                <?php endif; ?>
            </button>
            <button type="button" class="adinco-btn-reset adinco-btn adinco-btn-outline adinco-btn-m"<?php echo $a->has_filters ? '' : ' hidden'; ?>>
                Limpiar
            </button>
            <?php if ($adinco_show_submit): ?>
                <button type="submit" class="adinco-btn-filter adinco-btn adinco-btn-m">
                    Buscar
                </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- CAMPOS ADICIONALES (off-canvas en mobile, en barra en desktop) -->
    <div class="adinco-filters-fields" id="adinco-filters-fields">
        <div class="adinco-filters-fields-header">
            <strong>Más filtros</strong>
            <button type="button" class="adinco-filters-close" aria-label="Cerrar filtros">&times;</button>
        </div>

        <!-- 5. Precio (dropdown: moneda + rango) -->
        <div class="adinco-filter-group adinco-drop" data-filter="precio">
            <span class="adinco-drop-label">Precio</span>
            <button type="button" class="adinco-drop-trigger" aria-haspopup="true" aria-expanded="false">
                <span class="adinco-drop-value"><?php echo $a->has_precio ? 'Aplicado' : 'Precio'; ?></span>
                <span class="adinco-drop-chev" aria-hidden="true"></span>
            </button>
            <div class="adinco-drop-panel adinco-price-panel" hidden>

                <!-- Precio (rango desde/hasta) + moneda del rango -->
                <div class="adinco-more-field">
                    <label>Precio</label>
                    <div class="adinco-price-range">
                        <input type="number" name="adinco_desde" min="0" step="any" placeholder="Desde" value="<?php echo esc_attr($a->raw_desde); ?>">
                        <input type="number" name="adinco_hasta" min="0" step="any" placeholder="Hasta" value="<?php echo esc_attr($a->raw_hasta); ?>">
                    </div>
                    <?php $switch_cur = in_array($a->filtro_moneda, array('ARS', 'USD'), true) ? $a->filtro_moneda : 'ARS'; ?>
                    <div class="adinco-price-switch">
                        <span class="adinco-more-label">Moneda del rango</span>
                        <div class="adinco-radio-row">
                            <?php foreach ($a->monedas_options as $cod => $true): ?>
                                <label>
                                    <input type="radio" class="adinco-currency-switch" name="adinco_moneda_rango" value="<?php echo esc_attr($cod); ?>" data-currency="<?php echo esc_attr($cod); ?>" <?php checked($switch_cur, $cod); ?>>
                                    <?php echo esc_html(isset($a->moneda_labels[$cod]) ? $a->moneda_labels[$cod] : $cod); ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Moneda (3 opciones) -->
                <div class="adinco-more-field">
                    <span class="adinco-more-label">Moneda</span>
                    <div class="adinco-radio-row">
                        <label>
                            <input type="radio" name="adinco_moneda" value="" <?php checked($a->filtro_moneda, ''); ?>>
                            Ambas
                        </label>
                        <?php foreach ($a->monedas_options as $cod => $true): ?>
                            <label>
                                <input type="radio" name="adinco_moneda" value="<?php echo esc_attr($cod); ?>" <?php checked($a->filtro_moneda, $cod); ?>>
                                <?php echo esc_html(isset($a->moneda_labels[$cod]) ? $a->moneda_labels[$cod] : $cod); ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- 6. Más filtros (dropdown) -->
        <div class="adinco-filter-group adinco-drop" data-filter="more">
            <span class="adinco-drop-label">Más filtros</span>
            <button type="button" class="adinco-drop-trigger" aria-haspopup="true" aria-expanded="false">
                <span class="adinco-drop-value"><?php echo $a->has_more ? 'Aplicado' : 'Más filtros'; ?></span>
                <span class="adinco-drop-chev" aria-hidden="true"></span>
            </button>
            <div class="adinco-drop-panel adinco-more-panel" hidden>
                <div class="adinco-more-field">
                    <label for="adinco_ambientes">Ambientes</label>
                    <select name="adinco_ambientes" id="adinco_ambientes">
                        <option value="">Cualquiera</option>
                        <?php foreach ($a->ambientes_opciones as $amb): ?>
                            <option value="<?php echo esc_attr($amb); ?>" <?php selected($a->filtro_ambientes, $amb); ?>><?php echo esc_html($amb); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="adinco-more-field">
                    <label for="adinco_banos">Baños</label>
                    <select name="adinco_banos" id="adinco_banos">
                        <option value="">Cualquiera</option>
                        <?php foreach ($a->banos_opciones as $b): ?>
                            <option value="<?php echo esc_attr($b); ?>" <?php selected($a->filtro_banos, $b); ?>><?php echo esc_html($b); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="adinco-more-field">
                    <label for="adinco_condicion">Condición</label>
                    <select name="adinco_condicion" id="adinco_condicion">
                        <option value="">Cualquiera</option>
                        <?php foreach ($a->condiciones_opciones as $c): ?>
                            <option value="<?php echo esc_attr($c); ?>" <?php selected($a->filtro_condicion, $c); ?>><?php echo esc_html($c); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="adinco-more-field adinco-more-field--full">
                    <span class="adinco-more-label">Servicio</span>
                    <div class="adinco-servicios-groups">
                        <?php foreach ($a->servicios_opciones as $s): ?>
                            <label class="adinco-opt adinco-servicio">
                                <input type="checkbox" name="adinco_servicio[]" value="<?php echo esc_attr($s); ?>" <?php checked(in_array($s, $a->filtro_servicios, true), true); ?>>
                                <span><?php echo esc_html($s); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="adinco-more-field adinco-more-field--full">
                    <span class="adinco-more-label">Fecha de publicación</span>
                    <div class="adinco-radio-row">
                        <label><input type="radio" name="adinco_fecha" value="" <?php checked($a->filtro_fecha, ''); ?>> Cualquiera</label>
                        <label><input type="radio" name="adinco_fecha" value="ayer" <?php checked($a->filtro_fecha, 'ayer'); ?>> Desde ayer</label>
                        <label><input type="radio" name="adinco_fecha" value="hoy" <?php checked($a->filtro_fecha, 'hoy'); ?>> Hoy</label>
                        <label><input type="radio" name="adinco_fecha" value="semana" <?php checked($a->filtro_fecha, 'semana'); ?>> Última semana</label>
                    </div>
                </div>
                <div class="adinco-more-field adinco-more-field--full">
                    <label for="adinco_antiguedad">Antigüedad</label>
                    <select name="adinco_antiguedad" id="adinco_antiguedad">
                        <option value="">Cualquiera</option>
                        <option value="o1" <?php selected($a->filtro_antiguedad, 'o1'); ?>>Hasta 5 años</option>
                        <option value="o2" <?php selected($a->filtro_antiguedad, 'o2'); ?>>De 5 a 10 años</option>
                        <option value="o3" <?php selected($a->filtro_antiguedad, 'o3'); ?>>De 10 a 20 años</option>
                        <option value="o4" <?php selected($a->filtro_antiguedad, 'o4'); ?>>Más de 20 años</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="adinco-filter-submit">
            <?php if ($adinco_show_submit): ?>
                <button type="submit" class="adinco-btn-filter adinco-btn adinco-btn-sm">
                    Buscar
                </button>
            <?php endif; ?>
            <button type="button" class="adinco-btn-reset adinco-btn adinco-btn-outline adinco-btn-sm"<?php echo $a->has_filters ? '' : ' hidden'; ?>>
                Limpiar
            </button>
        </div>
    </div>
</form>
