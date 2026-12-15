<?php
/**
 * Adinco_Filtros — Motor reutilizable de filtrado del catálogo.
 *
 * Encapsula la captura del estado de los filtros (desde query vars y $_GET),
 * las opciones disponibles, la lógica de filtrado y el conteo de activos.
 * Lo usan tanto el shortcode del catálogo como el bloque de búsqueda, para
 * no repetir código.
 */
if (!defined('ABSPATH')) {
    exit;
}

class Adinco_Filtros {

    /** @var array Propiedades sin filtrar. */
    public $properties = array();

    /** @var array|null Parámetros explícitos (REST). Si null usa $_GET + query vars. */
    public $params = null;

    // Estado capturado.
    public $filtro_busqueda = '';
    public $filtro_operacion = '';
    public $filtro_tipo = array();
    public $filtro_moneda = '';
    public $raw_desde = '';
    public $raw_hasta = '';
    public $filtro_desde = null;
    public $filtro_hasta = null;
    public $filtro_ambientes = '';
    public $filtro_banos = '';
    public $filtro_servicios = array();
    public $filtro_fecha = '';
    public $filtro_antiguedad = '';
    public $filtro_condicion = '';

    // Opciones disponibles.
    public $tipos_disponibles = array();
    public $operaciones_disponibles = array();
    public $monedas_options = array();
    public $moneda_labels = array('ARS' => 'Pesos', 'USD' => 'Dólares');
    public $ambientes_opciones = array();
    public $banos_opciones = array();
    public $condiciones_opciones = array();
    public $servicios_opciones = array();

    // Banderas.
    public $has_more = false;
    public $has_precio = false;
    public $has_filters = false;
    public $filtros_activos = 0;

    // Umbrales de fecha.
    public $th_today;
    public $th_ayer;
    public $th_semana;

    /** @var array Resultado del filtrado. */
    public $filtered = array();

    public function __construct($properties, $params = null) {
        $this->properties = $properties;
        $this->params = is_array($params) ? $params : null;

        $this->th_today  = strtotime('today');
        $this->th_ayer   = strtotime('yesterday');
        $this->th_semana = strtotime('-7 days');

        $this->capture();
        $this->build_options();
        $this->result();
    }

    /**
     * Devuelve las propiedades que pasan los filtros.
     */
    public function get_filtered() {
        return $this->filtered;
    }

    private function capture() {
        // ¿Usamos el estado global de la página o parámetros explícitos (REST)?
        $use_qv = ($this->params === null);
        $src    = $use_qv ? $_GET : $this->params;

        $qv_operacion = $use_qv ? get_query_var('adinco_operacion') : '';
        $qv_tipo      = $use_qv ? get_query_var('adinco_tipo') : '';

        $this->tipos_disponibles = array_unique(array_column($this->properties, 'property_type'));
        $this->operaciones_disponibles = array_unique(array_column($this->properties, 'type'));
        sort($this->tipos_disponibles);
        sort($this->operaciones_disponibles);

        // Si la URL amigable trae 1 solo parámetro, detectamos si es Operación o Tipo.
        if ($qv_operacion && empty($qv_tipo)) {
            $val_clean = is_scalar($qv_operacion) ? sanitize_text_field((string) $qv_operacion) : '';
            $es_operacion = false;
            if ($val_clean !== '') {
                foreach ($this->operaciones_disponibles as $op) {
                    if (self::slugify($op) === self::slugify($val_clean)) {
                        $qv_operacion = $op;
                        $es_operacion = true;
                        break;
                    }
                }
                if (!$es_operacion) {
                    foreach ($this->tipos_disponibles as $t) {
                        if (self::slugify($t) === self::slugify($val_clean)) {
                            $qv_tipo = $t;
                            break;
                        }
                    }
                    $qv_operacion = '';
                }
            }
        }

        $this->filtro_busqueda = isset($src['adinco_busqueda']) ? sanitize_text_field($src['adinco_busqueda']) : '';

        // Tipo: siempre array plano de strings (query var + GET).
        $this->filtro_tipo = array();
        if (!empty($qv_tipo)) {
            foreach ((array) $qv_tipo as $qvt) {
                if (!is_scalar($qvt)) { continue; }
                $str_qvt = (string) $qvt;
                foreach ($this->tipos_disponibles as $t) {
                    if (self::slugify($t) === self::slugify($str_qvt) && !in_array($t, $this->filtro_tipo, true)) {
                        $this->filtro_tipo[] = $t;
                        break;
                    }
                }
            }
        }
        if (!empty($src['adinco_tipo'])) {
            foreach ((array) $src['adinco_tipo'] as $_t) {
                if (!is_scalar($_t)) { continue; }
                $sanitized_t = sanitize_text_field((string) $_t);
                if (!in_array($sanitized_t, $this->filtro_tipo, true)) {
                    $this->filtro_tipo[] = $sanitized_t;
                }
            }
        }

        $this->filtro_operacion = is_scalar($qv_operacion) && !empty($qv_operacion)
            ? sanitize_text_field((string) $qv_operacion)
            : (isset($src['adinco_operacion']) ? sanitize_text_field($src['adinco_operacion']) : '');

        $this->filtro_moneda = isset($src['adinco_moneda']) ? sanitize_text_field($src['adinco_moneda']) : '';

        $this->raw_desde = isset($src['adinco_desde']) ? sanitize_text_field($src['adinco_desde']) : '';
        $this->raw_hasta = isset($src['adinco_hasta']) ? sanitize_text_field($src['adinco_hasta']) : '';
        $this->filtro_desde = ($this->raw_desde !== '') ? (float) str_replace(',', '.', $this->raw_desde) : null;
        $this->filtro_hasta = ($this->raw_hasta !== '') ? (float) str_replace(',', '.', $this->raw_hasta) : null;

        // Más filtros.
        $this->filtro_ambientes = isset($src['adinco_ambientes']) ? sanitize_text_field($src['adinco_ambientes']) : '';
        $this->filtro_banos = isset($src['adinco_banos']) ? sanitize_text_field($src['adinco_banos']) : '';

        $this->filtro_servicios = array();
        if (!empty($src['adinco_servicio'])) {
            foreach ((array) $src['adinco_servicio'] as $_s) {
                if (is_scalar($_s)) {
                    $this->filtro_servicios[] = sanitize_text_field((string) $_s);
                }
            }
        }

        $this->filtro_fecha = isset($src['adinco_fecha']) ? sanitize_text_field($src['adinco_fecha']) : '';
        $this->filtro_antiguedad = isset($src['adinco_antiguedad']) ? sanitize_text_field($src['adinco_antiguedad']) : '';
        $this->filtro_condicion = isset($src['adinco_condicion']) ? sanitize_text_field($src['adinco_condicion']) : '';
    }

    private function build_options() {
        $this->monedas_options = array();
        foreach ($this->properties as $p) {
            $cod = isset($p['price']['currency']) ? trim($p['price']['currency']) : '';
            if ($cod !== '') {
                $this->monedas_options[$cod] = true;
            }
        }
        ksort($this->monedas_options);

        $ambientes = array();
        $banos = array();
        $condiciones = array();
        $servicios = array();
        foreach ($this->properties as $prop) {
            if (isset($prop['rooms']) && $prop['rooms'] !== '') {
                $ambientes[(string) $prop['rooms']] = true;
            }
            if (isset($prop['bathrooms']) && $prop['bathrooms'] !== '') {
                $banos[(string) $prop['bathrooms']] = true;
            }
            if (isset($prop['condition']) && $prop['condition'] !== '') {
                $condiciones[$prop['condition']] = true;
            }
            foreach ((array) ($prop['services'] ?? array()) as $s) {
                if (is_string($s) && $s !== '') {
                    $servicios[$s] = true;
                }
            }
        }
        $this->ambientes_opciones = array_keys($ambientes);
        $this->banos_opciones = array_keys($banos);
        $this->condiciones_opciones = array_keys($condiciones);
        $this->servicios_opciones = array_keys($servicios);
        usort($this->ambientes_opciones, function ($a, $b) { return (int) $a - (int) $b; });
        usort($this->banos_opciones, function ($a, $b) { return (int) $a - (int) $b; });
        sort($this->condiciones_opciones);
        sort($this->servicios_opciones);

        $this->has_more = ($this->filtro_ambientes !== '' || $this->filtro_banos !== '' || !empty($this->filtro_servicios)
            || $this->filtro_fecha !== '' || $this->filtro_antiguedad !== '' || $this->filtro_condicion !== '');
        $this->has_precio = ($this->filtro_moneda !== '' || $this->filtro_desde !== null || $this->filtro_hasta !== null);
        $this->has_filters = ($this->filtro_busqueda !== '' || !empty($this->filtro_tipo) || $this->filtro_operacion !== ''
            || $this->has_precio || $this->has_more);

        // Nº de filtros activos (badge del botón móvil "Filtros").
        $n = 0;
        if ($this->filtro_busqueda !== '')   { $n++; }
        if ($this->filtro_operacion !== '')  { $n++; }
        $n += count($this->filtro_tipo);
        if ($this->has_precio)               { $n++; }
        if ($this->filtro_ambientes !== '')  { $n++; }
        if ($this->filtro_banos !== '')      { $n++; }
        if ($this->filtro_condicion !== '')  { $n++; }
        $n += count($this->filtro_servicios);
        if ($this->filtro_fecha !== '')      { $n++; }
        if ($this->filtro_antiguedad !== '') { $n++; }
        $this->filtros_activos = $n;
    }

    private function result() {
        $this->filtered = array_filter($this->properties, array($this, 'match'));
        if (empty($this->filtered)) {
            $this->filtered = array();
        }
    }

    /**
     * ¿Cumple una propiedad todos los filtros? (callback del array_filter)
     */
    public function match($prop) {
        if (!empty($this->filtro_tipo)) {
            $match_tipo = false;
            foreach ($this->filtro_tipo as $ft) {
                if (self::slugify($prop['property_type'] ?? '') === self::slugify($ft)) {
                    $match_tipo = true;
                    break;
                }
            }
            if (!$match_tipo) { return false; }
        }

        if (!empty($this->filtro_operacion) && self::slugify($prop['type'] ?? '') !== self::slugify($this->filtro_operacion)) {
            return false;
        }

        if (!empty($this->filtro_busqueda)) {
            $haystack = strtolower(
                ($prop['city'] ?? '') . ' ' .
                ($prop['neighborhood'] ?? '') . ' ' .
                ($prop['region'] ?? '') . ' ' .
                ($prop['address'] ?? '')
            );
            if (strpos($haystack, strtolower(trim($this->filtro_busqueda))) === false) {
                return false;
            }
        }

        if (($this->filtro_moneda === 'ARS' || $this->filtro_moneda === 'USD') && ($prop['price']['currency'] ?? '') !== $this->filtro_moneda) {
            return false;
        }
        $precio = (float) ($prop['price']['value'] ?? 0);
        if ($this->filtro_desde !== null && $precio < $this->filtro_desde) { return false; }
        if ($this->filtro_hasta !== null && $precio > $this->filtro_hasta) { return false; }

        if ($this->filtro_ambientes !== '' && (string) ($prop['rooms'] ?? '') !== (string) $this->filtro_ambientes) { return false; }
        if ($this->filtro_banos !== '' && (string) ($prop['bathrooms'] ?? '') !== (string) $this->filtro_banos) { return false; }
        if (!empty($this->filtro_servicios) && !array_intersect($this->filtro_servicios, (array) ($prop['services'] ?? array()))) { return false; }
        if ($this->filtro_condicion !== '' && ($prop['condition'] ?? '') !== $this->filtro_condicion) { return false; }

        if ($this->filtro_fecha !== '') {
            $fecha_ts = strtotime($prop['date'] ?? '');
            if ($fecha_ts === false) { return false; }
            if ($this->filtro_fecha === 'hoy' && $fecha_ts < $this->th_today) { return false; }
            if ($this->filtro_fecha === 'ayer' && $fecha_ts < $this->th_ayer) { return false; }
            if ($this->filtro_fecha === 'semana' && $fecha_ts < $this->th_semana) { return false; }
        }

        if ($this->filtro_antiguedad !== '') {
            $old_value = isset($prop['old']) ? (int) $prop['old'] : 0;
            if ($this->filtro_antiguedad === 'o1' && $old_value >= 5) { return false; }
            if ($this->filtro_antiguedad === 'o2' && ($old_value < 5 || $old_value >= 10)) { return false; }
            if ($this->filtro_antiguedad === 'o3' && ($old_value < 10 || $old_value >= 20)) { return false; }
            if ($this->filtro_antiguedad === 'o4' && $old_value < 20) { return false; }
        }

        return true;
    }

    /**
     * Normaliza un texto a un "slug" para comparar valores del catálogo.
     */
    public static function slugify($str) {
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
