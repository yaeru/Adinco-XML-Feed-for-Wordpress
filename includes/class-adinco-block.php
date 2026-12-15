<?php
if (!defined('ABSPATH')) {
    exit;
}

class Adinco_Block {

    public static function init() {
        add_action('init', array(__CLASS__, 'register_adinco_property_block'));
    }

    public static function register_adinco_property_block() {
        if (!function_exists('register_block_type')) {
            return;
        }

        wp_register_script(
            'adinco-block-editor-js',
            ADINCO_URL . 'assets/js/adinco-block.js',
            array('wp-blocks', 'wp-element', 'wp-editor', 'wp-components', 'wp-i18n'),
            '1.3.0',
            true
        );

        register_block_type('adinco/propiedades-grid', array(
            'editor_script'   => 'adinco-block-editor-js',
            'render_callback' => array(__CLASS__, 'render_block_html'),
            'attributes'      => array(
                'cantidad'   => array(
                    'type'    => 'number',
                    'default' => 6,
                ),
                'columnas'   => array(
                    'type'    => 'number',
                    'default' => 3,
                ),
                'operacion'  => array(
                    'type'    => 'string',
                    'default' => '',
                ),
                'tipo'       => array(
                    'type'    => 'string',
                    'default' => '',
                ),
                'moneda'     => array(
                    'type'    => 'string',
                    'default' => '',
                ),
                'orden'      => array(
                    'type'    => 'string',
                    'default' => 'date_desc',
                ),
                'paginacion' => array(
                    'type'    => 'boolean',
                    'default' => false,
                ),
            ),
        ));

        register_block_type('adinco/filtro-busqueda', array(
            'editor_script'   => 'adinco-block-editor-js',
            'render_callback' => array(__CLASS__, 'render_search_block_html'),
            'attributes'      => array(),
        ));
    }

    /**
     * Render del bloque buscador: el mismo formulario de filtros, que redirige
     * al catálogo. No requiere atributos: toma el estado desde query vars/GET.
     */
    public static function render_search_block_html() {
        $properties = Adinco_Cache::get_properties();
        if (empty($properties)) {
            return '<p>No hay propiedades disponibles en este momento.</p>';
        }
        $ad = new Adinco_Filtros($properties);
        $adinco_show_submit = true;
        $adinco_form_action = home_url('/propiedades/');
        ob_start();
        include ADINCO_PATH . 'includes/template-parts/adinco-filters-form.php';
        return ob_get_clean();
    }

    public static function render_block_html($attributes) {$cantidad   = isset($attributes['cantidad']) ? intval($attributes['cantidad']) : 6;
        $columnas   = isset($attributes['columnas']) ? intval($attributes['columnas']) : 3;
        $operacion  = isset($attributes['operacion']) ? trim($attributes['operacion']) : '';$tipo       = isset($attributes['tipo']) ? trim($attributes['tipo']) : '';
        $moneda     = isset($attributes['moneda']) ? trim($attributes['moneda']) : '';$orden      = isset($attributes['orden']) ? trim($attributes['orden']) : 'date_desc';
        $paginacion = !empty($attributes['paginacion']);

        $properties = Adinco_Cache::get_properties();
        if (empty($properties)) {
            return '<p>No hay propiedades disponibles en este momento.</p>';
        }

        // 1. Filtrado por Tipo, Operación y Moneda
        $filtered = array_filter($properties, function($prop) use ($tipo, $operacion,$moneda) {
            if (!empty($tipo) && isset($prop['property_type']) && strcasecmp(trim($prop['property_type']),$tipo) !== 0) {
                return false;
            }
            if (!empty($operacion) && isset($prop['type']) && strcasecmp(trim($prop['type']),$operacion) !== 0) {
                return false;
            }
            if (!empty($moneda)) {$prop_currency = isset($prop['price']['currency']) ? trim($prop['price']['currency']) : '';
                if (strcasecmp($prop_currency,$moneda) !== 0) {
                    return false;
                }
            }
            return true;
        });

        if (empty($filtered)) {
            return '<p>No se encontraron propiedades con los criterios seleccionados.</p>';
        }

        // 2. Ordenamiento
        usort($filtered, function($a, $b) use ($orden) {
            switch ($orden) {
                case 'price_asc':
                    return ((float)($a['price']['value'] ?? 0)) <=> ((float)($b['price']['value'] ?? 0));
                case 'price_desc':
                    return ((float)($b['price']['value'] ?? 0)) <=> ((float)($a['price']['value'] ?? 0));
                case 'title_asc':
                    return strcasecmp($a['title'] ?? '',$b['title'] ?? '');
                case 'date_desc':
                default:
                    $time_a = strtotime($a['date'] ?? '') ?: 0;
                    $time_b = strtotime($b['date'] ?? '') ?: 0;
                    return $time_b <=>$time_a;
            }
        });

        // 3. Manejo de Paginación vs Límite Fijo
        $current_page = 1;
        $total_pages  = 1;
        $current_url  = remove_query_arg('paged_adinco');

        if ($paginacion) {$current_page = isset($_GET['paged_adinco']) ? max(1, intval($_GET['paged_adinco'])) : 1;
            $total_items  = count($filtered);
            $total_pages  = ceil($total_items / $cantidad);$offset       = ($current_page - 1) *$cantidad;
            $items_to_show = array_slice($filtered, $offset,$cantidad, true);
        } else {
            $items_to_show = array_slice($filtered, 0,$cantidad, true);
        }

        ob_start();
        ?>
        <div class="adinco-block-container">
            <div class="adinco-grid" style="--adinco-cols: <?php echo esc_attr($columnas); ?>;">
                <?php foreach ($items_to_show as$prop): ?>
                    <?php include ADINCO_PATH . 'includes/template-parts/adinco-prop-card.php'; ?>
                <?php endforeach; ?>
            </div>

            <?php if ($paginacion &&$total_pages > 1): ?>
                <div class="adinco-pagination">
                    <?php
                    $range = 2;
                    $show_dots = false;

                    if ($current_page > 1): ?>
                        <a href="<?php echo esc_url(add_query_arg('paged_adinco', $current_page - 1,$current_url)); ?>" class="adinco-page-num prev">&laquo;</a>
                    <?php endif;

                    for ($i = 1; $i <= $total_pages; $i++):
                        if ($i == 1 || $i ==$total_pages || ($i >=$current_page - $range &&$i <= $current_page +$range)):
                            $active_class = ($i === $current_page) ? 'active' : '';$page_url = add_query_arg('paged_adinco', $i,$current_url);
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

                    if ($current_page <$total_pages): ?>
                        <a href="<?php echo esc_url(add_query_arg('paged_adinco', $current_page + 1,$current_url)); ?>" class="adinco-page-num next">&raquo;</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }
}